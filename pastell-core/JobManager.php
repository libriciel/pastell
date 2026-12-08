<?php

use Monolog\Logger;
use Pastell\Configuration\JobStatus;
use Pastell\Service\Daemon\JobCreationService;
use Pastell\Service\Document\DocumentEntiteService;
use Pastell\Service\Connecteur\Frequence\ConnecteurFrequenceService;

class JobManager
{
    public function __construct(
        private readonly JobQueueSQL $jobQueueSQL,
        private readonly DaemonSQL $daemonSQL,
        private readonly DocumentSQL $document,
        private readonly DocumentActionEntiteSQL $documentActionEntiteSQL,
        private readonly DocumentEntiteService $documentEntiteService,
        private readonly DocumentTypeFactory $documentTypeFactory,
        private readonly ConnecteurEntiteSQL $connecteurEntiteSQL,
        private readonly ConnecteurFrequenceService $connecteurFrequenceService,
        private readonly JobCreationService $jobCreationService,
        private readonly Logger $logger,
        private $disable_job_queue = false
    ) {
    }

    public function setDisableJobQueue($disable_job_queue)
    {
        $this->disable_job_queue = $disable_job_queue;
    }

    /**
     * @throws UnrecoverableException
     */
    public function setJobForDocument($id_e, $id_d, $last_message, ?string $action_name = null)
    {
        if ($this->disable_job_queue) {
            return true;
        }

        if (isset($action_name)) {
            $id_job = $this->jobQueueSQL->getJobIdForDocumentAndAction($id_e, $id_d, $action_name);
        } else {
            $id_job = $this->jobQueueSQL->getJobIdForDocument($id_e, $id_d);
        }

        $infoDocument = $this->document->getInfo($id_d);
        $etat_source = $this->documentActionEntiteSQL->getLastAction($id_e, $id_d);
        $etat_cible = $this->documentTypeFactory->getFluxDocumentType($infoDocument['type'])->getAction()->getActionAutomatique($etat_source);
        $job = $this->jobQueueSQL->getJob($id_job);

        if (!$etat_cible) {
            if ($job) {
                $this->jobQueueSQL->deleteJob($id_job);
            }
            return false;
        }

        if ($job && $job->etat_cible != $etat_cible) {
            $this->jobQueueSQL->deleteJob($id_job);
            $id_job = false;
        }

        if (!$id_job) {
            return $this->createJobForDocument($id_e, $id_d, 0, $last_message, $etat_cible);
        }

        $this->updateJob($id_job, $last_message);
        return $id_job;
    }

    public function deleteJobForDocument(int $id_e, string $id_d, ?string $action_name = null): void
    {
        if (isset($action_name)) {
            $id_job = $this->jobQueueSQL->getJobIdForDocumentAndAction($id_e, $id_d, $action_name);
        } else {
            $id_job = $this->jobQueueSQL->getJobIdForDocument($id_e, $id_d);
        }
        if ($id_job) {
            $this->jobQueueSQL->deleteJob($id_job);
        }
    }

    /**
     * @throws UnrecoverableException
     */
    public function setTraitementLot($id_e, $id_d, $id_u, $action, string $verrou = '')
    {
        if ($this->disable_job_queue) {
            return true;
        }
        return $this->createJobForDocument($id_e, $id_d, $id_u, "Action programmée sur le document", $action, $verrou);
    }

    /**
     * @throws UnrecoverableException
     */
    public function setJobForConnecteur($id_ce, $action_name, $last_message)
    {
        if ($this->disable_job_queue) {
            return true;
        }

        $info_connecteur = $this->connecteurEntiteSQL->getInfo($id_ce);

        $documentType = ($info_connecteur['global']) ?
            $this->documentTypeFactory->getGlobalDocumentType($info_connecteur['id_connecteur'])
            : $this->documentTypeFactory->getEntiteDocumentType($info_connecteur['id_connecteur']);

        $all_action = $documentType->getAction()->getAutoAction();
        if (empty($all_action[$action_name])) {
            return false;
        }

        $id_job = $this->jobQueueSQL->getJobIdForConnecteur($id_ce, $action_name);

        if (!$id_job) {
            return $this->createJobForConnecteur($id_ce, $action_name);
        }

        $this->updateJob($id_job, $last_message);
        return $id_job;
    }

    /**
     * @throws UnrecoverableException
     */
    private function createJobForDocument($id_e, $id_d, $id_u = 0, $last_message = '', $action = '', string $verrou = '')
    {
        $job = new Job();
        $job->type = Job::TYPE_DOCUMENT;
        $job->id_e = $id_e;
        $job->id_d = $id_d;
        $job->id_u = $id_u;
        $job->last_message = $last_message;
        $job->etat_source = $this->documentActionEntiteSQL->getLastAction($id_e, $id_d) ?? '';
        $job->etat_cible = $action;
        $now = date('Y-m-d H:i:s');
        $job->next_try = $now;
        $job->id_verrou = $verrou ?: $this->connecteurFrequenceService->getForJob($job)->id_verrou;
        $job->id_daemon = $this->daemonSQL->getClosestDaemon($job->id_e);
        $this->deleteDocument($id_e, $id_d);
        return $this->jobCreationService->create($job);
    }

    /**
     * @throws UnrecoverableException
     */
    private function createJobForConnecteur($id_ce, $action_name)
    {
        $info = $this->connecteurEntiteSQL->getInfo($id_ce);
        $job = new Job();
        $job->type = Job::TYPE_CONNECTEUR;
        $job->id_e = $info['id_e'];
        $job->id_ce = $info['id_ce'];
        $job->etat_source = $action_name;
        $job->etat_cible = $action_name;
        $now = date('Y-m-d H:i:s');
        $job->next_try = $now;
        $job->id_verrou = $this->connecteurFrequenceService->getForJob($job)->id_verrou;
        $job->id_daemon = $this->daemonSQL->getClosestDaemon($job->id_e);
        return $this->jobCreationService->create($job);
    }

    private function updateJob($id_job, $last_message)
    {
        $job = $this->jobQueueSQL->getJob($id_job);
        $job->last_message = $last_message;
        $job->last_try = date('Y-m-d H:i:s');
        if ($job->nb_try == 0) {
            $job->first_try = date('Y-m-d H:i:s');
        }
        $connecteurFrequenceData = $this->connecteurFrequenceService->getForJob($job);
        try {
            $job->next_try = $this->connecteurFrequenceService->getNextTry(
                $connecteurFrequenceData->expression,
                (int)$job->nb_try
            );
        } catch (Exception $e) {
            $this->jobQueueSQL->lock($id_job, JobStatus::SUSPENDED_TRY_MAX);
            return;
        }
        $job->id_verrou = $connecteurFrequenceData->id_verrou;
        $job->nb_try++;
        $this->jobQueueSQL->updateJob($job);
    }

    public function deleteConnecteur($id_ce)
    {
        $this->jobQueueSQL->deleteConnecteur($id_ce);
    }

    public function deleteDocument($id_e, $id_d)
    {
        $this->jobQueueSQL->deleteDocument($id_e, $id_d);
    }

    public function deleteDocumentForAllEntities(string $id_d): void
    {
        $this->jobQueueSQL->deleteDocumentForAllEntities($id_d);
    }

    public function hasActionProgramme($id_e, $id_d)
    {
        return $this->jobQueueSQL->hasDocumentJob($id_e, $id_d);
    }

    public function setTraitementParLotBulk($id_e, $type, $etat_source, $etat_cible)
    {
        $document_list = $this->documentEntiteService->getDocumentsByLastAction($id_e, $type, $etat_source);
        foreach ($document_list as $document_info) {
            $this->logger->info("[BULK ACTION $id_e,$type] {$document_info['id_d']} ({$document_info['titre']}): {$document_info['last_action']} -> $etat_cible");
            $this->setTraitementLot($id_e, $document_info['id_d'], 0, $etat_cible);
        }
    }
}
