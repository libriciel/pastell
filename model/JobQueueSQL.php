<?php

use Pastell\Service\Entite\EntityInfoService;

class JobQueueSQL extends SQL
{
    public function __construct(
        SQLQuery $sqlQuery,
        private readonly WorkerSQL $workerSQL,
        private readonly DaemonSQL $daemonSQL,
        private readonly DocumentSQL $documentSQL,
        private readonly EntityInfoService $entityInfoService,
        private readonly ConnecteurEntiteSQL $connecteurSQL
    ) {
        parent::__construct($sqlQuery);
    }

    private function mapToJob(array $job_info): Job
    {
        $job = new Job();
        $job->id_e = $job_info['id_e'];
        $job->id_d = $job_info['id_d'];
        $job->id_u = $job_info['id_u'];
        $job->id_ce = $job_info['id_ce'];
        $job->etat_source = $job_info['etat_source'];
        $job->etat_cible = $job_info['etat_cible'];
        $job->type = $job_info['type'];
        $job->last_message = $job_info['last_message'];
        $job->is_lock = $job_info['is_lock'];
        $job->lock_since = $job_info['lock_since'];
        $job->id_verrou = $job_info['id_verrou'];
        $job->nb_try = $job_info['nb_try'];
        $job->first_try = $job_info['first_try'];
        $job->last_try = $job_info['last_try'];
        $job->next_try = $job_info['next_try'];
        $job->id_job = $job_info['id_job'];
        $job->id_daemon = $job_info['id_daemon'];
        $job->daemon = $this->daemonSQL->getDaemon($job->id_daemon);
        $job->worker = $this->workerSQL->getRunningWorker($job->id_job);
        $job->entite_denomination = $this->entityInfoService->getDenomination((int)$job->id_e);
        if ($job->type === Job::TYPE_DOCUMENT) {
            $document_info = $this->documentSQL->getInfo($job->id_d);
            if ($document_info) {
                $job->document_titre = $document_info['titre'];
            }
        } elseif ($job->type === Job::TYPE_CONNECTEUR) {
            $connecteur_info = $this->connecteurSQL->getInfo($job->id_ce);
            if ($connecteur_info) {
                $job->connecteur_libelle = $connecteur_info['libelle'];
            }
        }
        return $job;
    }

    private function mapResultToJobList(array $result): array
    {
        $job_list = [];
        foreach ($result as $job_info) {
            $job_list[] = $this->mapToJob($job_info);
        }
        return $job_list;
    }

    private function getOneHourBefore(string $date): string
    {
        return date(Date::DATE_ISO, strtotime($date . ' -1 hour'));
    }

    public function deleteConnecteur($id_ce)
    {
        if ($id_ce == 0) {
            return;
        }
        $sql = <<<SQL
DELETE FROM job_queue WHERE id_ce = ?
SQL;
        $this->query($sql, $id_ce);
    }

    public function deleteDocument($id_e, $id_d)
    {
        $sql = <<<SQL
DELETE FROM job_queue WHERE id_e = ? AND id_d = ?
SQL;
        $this->query($sql, $id_e, $id_d);
    }

    public function deleteDocumentForAllEntities(string $id_d): void
    {
        $sql = <<<SQL
DELETE FROM job_queue WHERE id_d = ?
SQL;
        $this->query($sql, $id_d);
    }

    public function deleteJob($id_job): void
    {
        $sql = <<<SQL
DELETE FROM worker WHERE id_job = ?
SQL;
        $this->query($sql, $id_job);

        $sql = <<<SQL
DELETE FROM job_queue WHERE id_job = ?
SQL;
        $this->query($sql, $id_job);
    }

    public function getJobIdForConnecteur($id_ce, $etat_source)
    {
        $sql = <<<SQL
SELECT id_job FROM job_queue WHERE id_ce = ? AND etat_source = ?
SQL;
        return $this->queryOne($sql, $id_ce, $etat_source);
    }

    public function getJobsForConnector(int $id_ce): array
    {
        $sql = <<<SQL
SELECT * FROM job_queue WHERE id_ce = ?
SQL;
        return $this->mapResultToJobList($this->query($sql, $id_ce));
    }

    public function getJobIdForDocument($id_e, $id_d)
    {
        $sql = <<<SQL
SELECT id_job FROM job_queue WHERE id_e = ? AND id_d = ?
SQL;
        return $this->queryOne($sql, $id_e, $id_d);
    }

    public function getJobsForDocument(string $id_d): array
    {
        $sql = <<<SQL
SELECT * FROM job_queue WHERE id_d = ?
SQL;
        return $this->mapResultToJobList($this->query($sql, $id_d));
    }

    public function getJobIdForDocumentAndAction(int $id_e, string $id_d, string $action)
    {
        $sql = <<<SQL
SELECT id_job FROM job_queue WHERE id_e = ? AND id_d = ? AND etat_cible = ?
SQL;
        return $this->queryOne($sql, $id_e, $id_d, $action);
    }

    /**
     * @param Job $job
     * @return string
     * @throws Exception
     * @deprecated 4.1.26 Use JobCreationService::create() instead
     */
    public function createJob(Job $job)
    {
        if (! $job->isTypeOK()) {
            throw new Exception("Type de job non pris en charge");
        }
        $sql = "INSERT INTO job_queue(type,id_e,id_d,id_u,etat_source,etat_cible,id_ce,id_verrou,next_try, id_daemon) VALUES (?,?,?,?,?,?,?,?,?,?)";
        $this->query($sql, $job->type, $job->id_e, $job->id_d, $job->id_u, $job->etat_source, $job->etat_cible, $job->id_ce, $job->id_verrou, $job->next_try, $job->id_daemon);
        $id_job = $this->lastInsertId();
        return $id_job;
    }

    public function insert(Job $job): int
    {
        $sql = <<<SQL
INSERT INTO job_queue (type, id_e, id_d, id_u, etat_source, etat_cible, id_ce, id_verrou, next_try, id_daemon)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
SQL;
        $this->query(
            $sql,
            $job->type,
            $job->id_e,
            $job->id_d,
            $job->id_u,
            $job->etat_source,
            $job->etat_cible,
            $job->id_ce,
            $job->id_verrou,
            $job->next_try,
            $job->id_daemon
        );
        return (int)$this->lastInsertId();
    }

    public function updateJob(Job $job)
    {
        $sql = <<<SQL
UPDATE job_queue
SET first_try = ?, last_try = ?, nb_try = ?, next_try = ?, last_message = ?, id_verrou = ?
WHERE id_job = ?
SQL;
        $this->query(
            $sql,
            $job->first_try,
            $job->last_try,
            $job->nb_try,
            $job->next_try,
            $job->getLastMessage(),
            $job->id_verrou,
            $job->id_job
        );
    }

    /**
     * @return Job|null
     */
    public function getJob($id_job)
    {
        $sql = <<<SQL
SELECT * FROM job_queue WHERE id_job = ?
SQL;
        $job_info = $this->queryOne($sql, $id_job);
        if (! $job_info) {
            return null;
        }
        return $this->mapToJob($job_info);
    }

    public function lock($id_job)
    {
        $sql = <<<SQL
UPDATE job_queue SET is_lock = 1, lock_since = ? WHERE id_job = ?
SQL;
        $this->query($sql, $this->getNow(), $id_job);
    }

    public function lockByVerrouAndEtat($id_verrou, $etat_source, $etat_cible)
    {
        $sql = <<<SQL
UPDATE job_queue SET is_lock = 1, lock_since = ? WHERE id_verrou = ? AND etat_source = ? AND etat_cible = ?
SQL;
        $this->query($sql, $this->getNow(), $id_verrou, $etat_source, $etat_cible);
    }

    public function unlockAll(?int $id_daemon = null): void
    {
        $sql = <<<SQL
UPDATE job_queue SET is_lock = 0
SQL;
        $params = [];
        if ($id_daemon !== null) {
            $sql .= ' WHERE id_daemon = ?';
            $params[] = $id_daemon;
        }
        $this->query($sql, $params);
    }

    public function unlock($id_job)
    {
        $sql = <<<SQL
UPDATE job_queue SET is_lock = 0 WHERE id_job = ?
SQL;
        $this->query($sql, $id_job);
    }

    public function unlockByVerrouAndEtat($id_verrou, $etat_source, $etat_cible)
    {
        $sql = <<<SQL
UPDATE job_queue SET is_lock = 0 WHERE id_verrou = ? AND etat_source = ? AND etat_cible = ?
SQL;
        $this->query($sql, $id_verrou, $etat_source, $etat_cible);
    }

    public function getStatInfo()
    {
        $sql = <<<SQL
SELECT count(*) FROM job_queue
SQL;
        $stat_info['nb_job'] = $this->queryOne($sql);

        $sql = <<<SQL
SELECT count(*) FROM job_queue WHERE is_lock = 1
SQL;
        $stat_info['nb_lock'] = $this->queryOne($sql);

        $sql = <<<SQL
SELECT count(*) FROM job_queue WHERE next_try < ? AND is_lock = 0
SQL;
        $stat_info['nb_wait'] = $this->queryOne($sql, $this->getNow());

        $stat_info['nb_lock_one_hour'] = $this->getNbLockSinceOneHour();

        return $stat_info;
    }

    public function getStatInfoForDaemon(int $id_daemon): array
    {
        $sql = <<<SQL
SELECT count(*) FROM job_queue WHERE id_daemon = ?
SQL;
        $stat_info['nb_job'] = $this->queryOne($sql, $id_daemon);

        $sql = <<<SQL
SELECT count(*) FROM job_queue WHERE is_lock = 1 AND id_daemon = ?
SQL;
        $stat_info['nb_lock'] = $this->queryOne($sql, $id_daemon);

        $sql = <<<SQL
SELECT count(*) FROM job_queue WHERE next_try < ? AND is_lock = 0 AND id_daemon = ?
SQL;
        $stat_info['nb_wait'] = $this->queryOne($sql, $this->getNow(), $id_daemon);

        $stat_info['nb_lock_one_hour'] = $this->getNbLockSinceOneHourForDaemon($id_daemon);

        return $stat_info;
    }

    public function getNbLockSinceOneHour(): ?int
    {
        $sql = <<<SQL
SELECT count(*) FROM job_queue WHERE is_lock = 1 AND lock_since < ?
SQL;
        return $this->queryOne($sql, $this->getOneHourBefore(date(Date::DATE_ISO)));
    }

    public function getNbLockSinceOneHourForDaemon(int $id_daemon): ?int
    {
        $sql = <<<SQL
SELECT count(*) FROM job_queue WHERE is_lock = 1 AND lock_since < ? AND id_daemon = ?
SQL;
        return $this->queryOne($sql, $this->getOneHourBefore(date(Date::DATE_ISO)), $id_daemon);
    }

    public function getMaxLastTryOneHourLate(int $id_daemon): ?string
    {
        $sql = <<<SQL
SELECT MAX(last_try) FROM job_queue WHERE next_try < ? AND nb_try > 0 AND is_lock = 0 AND id_daemon = ?
SQL;
        return $this->queryOne($sql, $this->getOneHourBefore(date(Date::DATE_ISO)), $id_daemon);
    }

    public function getLateJobs(int $id_daemon): array
    {
        $sql = <<<SQL
SELECT * FROM job_queue
WHERE next_try < ? AND nb_try > 0 AND is_lock = 0 AND id_daemon = ?
ORDER BY next_try DESC
SQL;
        return $this->mapResultToJobList(
            $this->query($sql, $this->getOneHourBefore(date(Date::DATE_ISO)), $id_daemon)
        );
    }

    /**
     * @deprecated 4.1.26 no longer used, to be deleted in 6.0.0
     */
    public function getJobLock()
    {
        $sql = "SELECT * FROM job_queue " .
                " WHERE is_lock=1" .
                " ORDER BY lock_since" .
                " LIMIT 20 ";
        return $this->query($sql);
    }

    public function hasDocumentJob($id_e, $id_d)
    {
        $sql = <<<SQL
SELECT count(*) FROM job_queue WHERE id_e = ? AND id_d = ?
SQL;
        return (bool)$this->queryOne($sql, $id_e, $id_d);
    }

    public function getCountJobByVerrouAndEtat()
    {
        $sql = <<<SQL
SELECT count(*) AS count, sum(is_lock) AS nb_lock, id_verrou, etat_source, etat_cible,
       max(last_try) AS last_try, sum(next_try < ?) AS nb_late
FROM job_queue
GROUP BY id_verrou, etat_source, etat_cible
ORDER BY count DESC, last_try ASC
SQL;
        return $this->query($sql, $this->getNow());
    }

    public function updateDaemon(int $job_id, int $id_daemon): void
    {
        $sql = <<<SQL
UPDATE job_queue SET id_daemon = ? WHERE id_job = ?
SQL;
        $this->query($sql, $id_daemon, $job_id);
    }

    /**
     * @return Job[]
     */
    public function getJobsByDaemon(int $id_daemon, ?int $limit = null, ?int $offset = null): array
    {
        $sql = <<<SQL
SELECT * FROM job_queue WHERE id_daemon = ? ORDER BY next_try DESC
SQL;
        if ($limit !== null) {
            $sql .= ' LIMIT ' . ($offset !== null ? "$offset, $limit" : "$limit");
        }
        return $this->mapResultToJobList($this->query($sql, $id_daemon));
    }

    /**
     * @return Job[]
     */
    public function getJobsByAncestor(int $id_e): array
    {
        $sql = <<<SQL
SELECT * FROM job_queue
JOIN entite_ancetre ON entite_ancetre.id_e = job_queue.id_e
WHERE entite_ancetre.id_e_ancetre = ?
SQL;
        return $this->mapResultToJobList($this->query($sql, $id_e));
    }

    /**
     * @return Job[]
     */
    public function getAllJobs(int $offset = 0, int $limit = 20): array
    {
        $sql = <<<SQL
SELECT * FROM job_queue ORDER BY next_try DESC LIMIT $offset, $limit
SQL;
        return $this->mapResultToJobList($this->query($sql));
    }

    /**
     * @return Job[]
     */
    public function getFilteredJobList(
        int $limit = 20,
        int $offset = 0,
        string $filtre = '',
        ?int $id_daemon = null
    ): array {
        if (!in_array($filtre, ['lock', 'actif', 'wait'])) {
            $filtre = '';
        }

        $sql = <<<SQL
SELECT *, job_queue.id_job AS id_job
FROM job_queue
LEFT JOIN worker ON job_queue.id_job = worker.id_job
WHERE 1 = 1
SQL;
        $params = [];
        if ($id_daemon !== null) {
            $sql .= ' AND job_queue.id_daemon = ?';
            $params[] = $id_daemon;
        }

        switch ($filtre) {
            case 'lock':
                $sql .= ' AND job_queue.is_lock = 1';
                break;
            case 'wait':
                $sql .= ' AND job_queue.next_try < ? AND job_queue.is_lock = 0';
                $params[] = $this->getNow();
                break;
            case 'actif':
                $sql .= ' AND worker.termine = 0';
                break;
        }

        $sql .= " ORDER BY job_queue.is_lock, job_queue.next_try LIMIT $offset, $limit";

        return $this->mapResultToJobList($this->query($sql, $params));
    }

    public function getNbJob($filtre, ?int $id_daemon = null): int
    {
        $sql = <<<SQL
SELECT count(*)
FROM job_queue
LEFT JOIN worker ON job_queue.id_job = worker.id_job
WHERE 1 = 1
SQL;
        $params = [];
        if ($id_daemon !== null) {
            $sql .= ' AND job_queue.id_daemon = ?';
            $params[] = $id_daemon;
        }
        if ($filtre === 'lock') {
            $sql .= ' AND job_queue.is_lock = 1';
        }
        if ($filtre === 'wait') {
            $sql .= ' AND job_queue.next_try < ?';
            $params[] = $this->getNow();
        }
        if ($filtre === 'actif') {
            $sql .= ' AND worker.termine = 0';
        }

        return $this->queryOne($sql, $params);
    }
}
