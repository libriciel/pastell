<?php

use Flow\Request;
use Pastell\File\Chunk\ChunkUploader;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireAccessService;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireFileService;
use Pastell\Service\Droit\DroitType;
use Pastell\Viewer\ViewerFactory;

class DonneesFormulaireControler extends PastellControler
{
    /**
     * @throws NotFoundException
     * @throws Exception
     */
    private function checkDroit(int $id_e, string $id_d, int $id_ce, string $key, DroitType $droitType): void
    {
        $id_u = $this->getAuthentification()->isConnected() ? (int) $this->getId_u() : null;
        $donneesFormulaireAccessService = $this->getInstance(DonneesFormulaireAccessService::class);
        if ($id_d !== '') {
            $is_allowed = $donneesFormulaireAccessService->hasDocumentAccess($id_u, $id_e, $id_d, $key, $droitType);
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
        $key = (string) $this->getPostOrGetInfo()->get('key');

        $this->checkDroit($id_e, $id_d, $id_ce, $key, DroitType::EDITION);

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
        $key = (string) $postOrGetInfo->get('key');
        $request = new Request();

        $this->checkDroit($id_e, $id_d, $id_ce, $key, DroitType::EDITION);

        if (\preg_match('#[^\w-]#', $field)) {
            throw new UnrecoverableException("Champ `$field` incorrect");
        }

        $chunkUploader = $this->getInstance(ChunkUploader::class);
        $uploaded_filename = basename($request->getFileName());
        $upload_filepath = \sprintf(
            '%s/%s_%s_%s_%s_%s_%s',
            $chunkUploader->getUploadChunkDirectory(),
            $id_e,
            $id_d,
            $id_ce,
            $field,
            time(),
            random_int(0, mt_getrandmax())
        );

        $this->getLogger()->debug(
            \sprintf(
                'Chargement partiel du fichier : %s dans (id_e=%s,id_d=%s,id_ce=%s,field=%s)',
                $upload_filepath,
                $id_e,
                $id_d,
                $id_ce,
                $field
            )
        );

        if ($chunkUploader->uploadChunk($upload_filepath)) {
            $donneesFormulaireFileService = $this->getInstance(DonneesFormulaireFileService::class);
            if ($id_d !== '') {
                $onChangeActionResultList = $donneesFormulaireFileService->addFileToDocument(
                    $id_e,
                    (int) $this->getId_u(),
                    $id_d,
                    $field,
                    $uploaded_filename,
                    $upload_filepath
                );
            } else {
                $onChangeActionResultList = $donneesFormulaireFileService->addFileToConnecteur(
                    (int) $this->getId_u(),
                    $id_ce,
                    $field,
                    $uploaded_filename,
                    $upload_filepath
                );
            }

            foreach ($onChangeActionResultList as $onChangeActionResult) {
                if (!$onChangeActionResult->success) {
                    $this->setLastError($onChangeActionResult->message);
                } elseif ($onChangeActionResult->message) {
                    $this->setLastMessage($onChangeActionResult->message);
                }
            }
            $this->getLogger()->debug('chargement terminé');
            unlink($upload_filepath);
        }

        $chunkUploader->pruneChunks();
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
        $key = (string) $this->getPostOrGetInfo()->get('key');

        $this->checkDroit($id_e, $id_d, $id_ce, $key, DroitType::LECTURE);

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
