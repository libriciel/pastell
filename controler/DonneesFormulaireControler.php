<?php

use Flow\Request;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireAccessService;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireChunkUploadService;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireFileService;
use Pastell\Service\Droit\DroitType;
use Pastell\Viewer\ViewerFactory;

class DonneesFormulaireControler extends PastellControler
{
    /**
     * @throws NotFoundException
     * @throws Exception
     */
    private function checkDroit(int $id_e, string $id_d, int $id_ce, DroitType $droitType): void
    {
        $id_u = $this->getAuthentification()->isConnected() ? (int) $this->getId_u() : null;
        $donneesFormulaireAccessService = $this->getInstance(DonneesFormulaireAccessService::class);
        if ($id_d !== '') {
            $is_allowed = $donneesFormulaireAccessService->hasDocumentDroit($id_u, $id_e, $id_d, $droitType);
        } elseif ($id_ce) {
            $is_allowed = $donneesFormulaireAccessService->hasConnecteurDroit($id_u, $id_ce, $droitType);
        } else {
            throw new Exception('id_d ou id_ce est obligatoire');
        }

        if (!$is_allowed) {
            echo 'KO';
            exit_wrapper();
        }
    }

    /**
     * @throws Exception
     */
    public function downloadAllAction()
    {
        $getInfo = $this->getGetInfo();
        $id_e = $getInfo->getInt('id_e');
        $id_d = (string) $getInfo->get('id_d');
        $id_ce = $getInfo->getInt('id_ce');
        $field = (string) $getInfo->get('field');

        $this->checkDroit($id_e, $id_d, $id_ce, DroitType::EDITION);

        $this->getInstance(DonneesFormulaireFileService::class)->sendArchive(
            $this->getDonneesFormulaireFactory()->getFromDocumentOrConnecteur($id_d, $id_ce),
            $id_e,
            $id_d !== '' ? $id_d : (string) $id_ce,
            $field,
        );
    }

    /**
     * @deprecated 4.1.27 Use DonneesFormulaireFileService::sendArchive() instead
     * @throws Exception
     */
    public function downloadAll($id_e, $id_d, $id_ce, $field)
    {
        $this->getInstance(DonneesFormulaireFileService::class)->sendArchive(
            $this->getDonneesFormulaireFactory()->getFromDocumentOrConnecteur($id_d, $id_ce),
            (int) $id_e,
            (string) ($id_d ?: $id_ce),
            $field,
        );
    }

    /**
     * @throws Exception
     */
    public function chunkUploadAction()
    {
        $postOrGetInfo = $this->getPostOrGetInfo();
        $id_e = $postOrGetInfo->getInt('id_e');
        $id_d = (string) $postOrGetInfo->get('id_d');
        $id_ce = $postOrGetInfo->getInt('id_ce');
        $field = (string) $postOrGetInfo->get('field');
        $request = new Request();
        $is_chunk_test = $this->getServerInfo('REQUEST_METHOD') === 'GET';

        $this->checkDroit($id_e, $id_d, $id_ce, DroitType::EDITION);

        $donneesFormulaireChunkUploadResult = $this->getInstance(DonneesFormulaireChunkUploadService::class)
            ->uploadChunk($id_e, (int) $this->getId_u(), $id_d, $id_ce, $field, $request, $is_chunk_test);
        foreach ($donneesFormulaireChunkUploadResult->on_change_action_result_list as $onChangeActionResult) {
            if (!$onChangeActionResult->success) {
                $this->setLastError($onChangeActionResult->message);
            } elseif ($onChangeActionResult->message) {
                $this->setLastMessage($onChangeActionResult->message);
            }
        }

        http_response_code($donneesFormulaireChunkUploadResult->chunkUploadStatus->getHttpStatusCode());
        echo json_encode(['csrf_token' => $this->getInstance(CSRFToken::class)->getCSRFToken()]);
        exit_wrapper();
    }

    /**
     * @throws Exception
     */
    public function visionneuseAction(): void
    {
        $getInfo = $this->getGetInfo();
        $id_e = $getInfo->getInt('id_e');
        $id_d = (string) $getInfo->get('id_d');
        $id_ce = $getInfo->getInt('id_ce');
        $field = (string) $getInfo->get('field');
        $num = $getInfo->getInt('num');

        $this->checkDroit($id_e, $id_d, $id_ce, DroitType::LECTURE);

        try {
            $viewerFactory = $this->getInstance(ViewerFactory::class);
            if ($id_d !== '') {
                $viewerFactory->display($id_d, $field, $num);
            } else {
                $viewerFactory->displayConnecteur($id_ce, $field, $num);
            }
        } catch (Exception $e) {
            echo 'Une erreur est survenue : ' . $e->getMessage();
        }
    }
}
