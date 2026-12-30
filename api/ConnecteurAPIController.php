<?php

use Flow\FileLockException;
use Flow\FileOpenException;
use Pastell\File\Chunk\ChunkRequest;
use Pastell\Service\Connecteur\ConnecteurActionExecutionService;
use Pastell\Service\Connecteur\ConnecteurCreationService;
use Pastell\Service\Connecteur\ConnecteurDeletionService;
use Pastell\Service\Connecteur\ConnecteurFileService;
use Pastell\Service\Connecteur\ConnecteurInfoService;
use Pastell\Service\Connecteur\ConnecteurModificationService;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireChunkUploadService;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Entite\RootEntity;

class ConnecteurAPIController extends BaseAPIController
{
    public function __construct(
        private readonly ConnecteurInfoService $connecteurInfoService,
        private readonly ConnecteurFileService $connecteurFileService,
        private readonly ConnecteurActionExecutionService $connecteurActionExecutionService,
        private readonly ConnecteurCreationService $connecteurCreationService,
        private readonly ConnecteurDeletionService $connecteurDeletionService,
        private readonly ConnecteurModificationService $connecteurModificationService,
        private readonly DonneesFormulaireChunkUploadService $donneesFormulaireChunkUploadService,
        private readonly EntityInfoService $entityInfoService,
    ) {
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function get()
    {
        if ($this->getFromQueryArgs(0) === 'all') {
            return $this->getAllConnecteurList();
        }
        $id_e = $this->getCheckedEntityId();

        if ($this->getFromQueryArgs(2)) {
            return $this->getConnecteurResource($id_e, $this->getConnecteurId());
        }
        return $this->getConnecteurList($id_e);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws DonneesFormulaireException
     * @throws FileLockException
     * @throws FileOpenException
     * @throws JsonException
     * @throws LogicException
     * @throws ConnecteurException
     * @throws Exception
     */
    public function post(): mixed
    {
        $id_e = $this->getCheckedEntityId();

        if ($this->getFromQueryArgs(2)) {
            $id_ce = $this->getConnecteurId();
            return match ($this->getFromQueryArgs(3)) {
                'chunk' => $this->uploadChunk($id_e, $id_ce),
                'action' => $this->executeAction($id_e, $id_ce),
                default => $this->uploadFile($id_e, $id_ce),
            };
        }
        return $this->createConnecteur($id_e);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws Exception
     */
    public function delete(): array
    {
        $id_e = $this->getCheckedEntityId();
        $id_ce = $this->getConnecteurId();

        if ($this->getFromQueryArgs(3) === 'file') {
            return $this->deleteFile($id_e, $id_ce);
        }

        $this->getCheckedConnecteurInfo($id_e, $id_ce, DroitType::EDITION);
        $this->connecteurDeletionService->deleteConnecteur($id_ce);
        return ['result' => self::RESULT_OK];
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws Exception
     */
    public function patch()
    {
        $id_e = $this->getCheckedEntityId();
        $id_ce = $this->getConnecteurId();

        return match ($this->getFromQueryArgs(3)) {
            'content' => $this->updateContent($id_e, $id_ce),
            'externalData' => $this->updateExternalData($id_e, $id_ce),
            default => $this->updateLibelle($id_e, $id_ce),
        };
    }

    /**
     * @deprecated 4.1.27 Use get() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function listAllConnecteur(): array
    {
        return $this->getAllConnecteurList();
    }

    /**
     * @deprecated 4.1.27 Use get() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function detail($id_e, $id_ce)
    {
        return $this->getConnecteurResource((int)$id_e, (int)$id_ce);
    }

    /**
     * @deprecated 4.1.27 Use get() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function getExternalData($id_ce)
    {
        return $this->getExternalDataList($this->getCheckedEntityId(), (int)$id_ce);
    }

    /**
     * @deprecated 4.1.27 Use patch() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function patchExternalData($id_e, $id_ce)
    {
        return $this->updateExternalData((int)$id_e, (int)$id_ce);
    }

    /**
     * @deprecated 4.1.27 Use ConnecteurFileService::getFilePath() and ConnecteurFileService::getFileName() instead
     * @throws NotFoundException
     * @throws Exception
     */
    public function getFichier($id_ce, mixed $field, mixed $num): array
    {
        if (!\ctype_digit((string)$num)) {
            throw new NotFoundException("Ce fichier n'existe pas");
        }
        $file_path = $this->getFilePath((int)$id_ce, (string)$field, (int)$num);
        return [$file_path, $this->connecteurFileService->getFileName((int)$id_ce, (string)$field, (int)$num)];
    }

    /**
     * @deprecated 4.1.27 Use get() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function readFichier($id_ce)
    {
        $this->sendFile($this->getCheckedEntityId(), (int)$id_ce);
    }

    /**
     * @deprecated 4.1.27 Use ConnecteurInfoService::getInfoForEntity() instead
     * @throws UnrecoverableException
     */
    public function checkedConnecteur($id_e, $id_ce)
    {
        return $this->connecteurInfoService->getInfoForEntity((int)$id_e, (int)$id_ce);
    }

    /**
     * @deprecated 4.1.27 Use patch() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function patchContent()
    {
        return $this->updateContent($this->getCheckedEntityId(), $this->getConnecteurId());
    }

    /**
     * @deprecated 4.1.27 Use post() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws Exception
     */
    public function postFile($id_e, $id_ce)
    {
        if ($this->getFromQueryArgs(3) === 'action') {
            return $this->executeAction((int)$id_e, (int)$id_ce);
        }
        return $this->uploadFile((int)$id_e, (int)$id_ce);
    }

    /**
     * @deprecated 4.1.27 Use post() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws Exception
     */
    public function postAction($id_e, $id_ce): array
    {
        return $this->executeAction((int)$id_e, (int)$id_ce);
    }

    /**
     * @deprecated 4.1.27 Use post() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws DonneesFormulaireException
     * @throws FileLockException
     * @throws FileOpenException
     * @throws LogicException
     * @throws JsonException
     * @throws Exception
     */
    public function postChunk(string $id_e, string $id_ce): array
    {
        return $this->uploadChunk((int)$id_e, (int)$id_ce);
    }

    private function getUserId(): int
    {
        return (int)$this->getUtilisateurId();
    }

    /**
     * @throws UnrecoverableException
     */
    private function getConnecteurId(): int
    {
        $id_ce = (string)$this->getFromQueryArgs(2);
        if (!\ctype_digit($id_ce)) {
            throw new UnrecoverableException("Ce connecteur n'existe pas.");
        }
        return (int)$id_ce;
    }

    /**
     * @throws NotFoundException
     * @throws ForbiddenException
     */
    private function getCheckedEntityId(): int
    {
        $id_e = $this->getFromQueryArgs(0) ?: 0;
        if ($id_e && (!\ctype_digit((string)$id_e) || $this->entityInfoService->getInfo((int)$id_e) === null)) {
            throw new NotFoundException("L'entité $id_e n'existe pas");
        }
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);
        return (int)$id_e;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    private function getCheckedConnecteurInfo(int $id_e, int $id_ce, DroitType $droitType): array
    {
        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, $droitType);
        return $this->connecteurInfoService->getInfoForEntity($id_e, $id_ce);
    }

    private function formatConnecteurInfo(array $connecteur_info): array
    {
        $connecteur_info['id_ce'] = (string)$connecteur_info['id_ce'];
        $connecteur_info['id_e'] = (string)$connecteur_info['id_e'];
        $connecteur_info['frequence_en_minute'] = (string)$connecteur_info['frequence_en_minute'];
        return $connecteur_info;
    }

    private function formatConnecteurList(array $connecteur_list): array
    {
        foreach ($connecteur_list as $i => $connecteur_info) {
            $connecteur_list[$i] = $this->formatConnecteurInfo($connecteur_info);
        }
        return $connecteur_list;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function getAllConnecteurList(): array
    {
        $id_connecteur = $this->getFromQueryArgs(1);

        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_CONNECTEUR, DroitType::LECTURE);

        if ($id_connecteur) {
            $connecteur_list = $this->connecteurInfoService->getAllByConnecteurId((string)$id_connecteur);
        } else {
            $connecteur_list = $this->connecteurInfoService->getAll();
        }
        return $this->formatConnecteurList($connecteur_list);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function getConnecteurList(int $id_e): array
    {
        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::LECTURE);
        return $this->formatConnecteurList($this->connecteurInfoService->getAllByEntity($id_e));
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function getConnecteurResource(int $id_e, int $id_ce): mixed
    {
        return match ($this->getFromQueryArgs(3)) {
            'file' => $this->sendFile($id_e, $id_ce),
            'externalData' => $this->getExternalDataList($id_e, $id_ce),
            default => $this->getDetail($id_e, $id_ce),
        };
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function getDetail(int $id_e, int $id_ce): array
    {
        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::LECTURE);
        return $this->getDetailWithoutCheck($id_e, $id_ce);
    }

    /**
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function getDetailWithoutCheck(int $id_e, int $id_ce): array
    {
        $connecteur_info = $this->connecteurInfoService->getInfoForEntity($id_e, $id_ce);

        $connecteur_info['data'] = $this->connecteurInfoService->getDataWithoutPassword($id_ce);
        $connecteur_info['action-possible'] = $this->connecteurActionExecutionService
            ->getPossibleActions($id_ce, $this->getUserId());
        return $this->formatConnecteurInfo($connecteur_info);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function getExternalDataList(int $id_e, int $id_ce): mixed
    {
        $field_name = (string)$this->getFromQueryArgs(4);

        $this->getCheckedConnecteurInfo($id_e, $id_ce, DroitType::EDITION);

        return $this->connecteurActionExecutionService->displayChoice($id_ce, $this->getUserId(), $field_name, true);
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    private function getFilePath(int $id_ce, string $field_name, int $num): string
    {
        try {
            return $this->connecteurFileService->getFilePath($id_ce, $field_name, $num);
        } catch (UnrecoverableException $e) {
            throw new NotFoundException($e->getMessage());
        }
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function sendFile(int $id_e, int $id_ce): never
    {
        $field_name = (string)$this->getFromQueryArgs(4);

        $this->getCheckedConnecteurInfo($id_e, $id_ce, DroitType::EDITION);

        try {
            $num = $this->getIntFromQueryArgs(5);
        } catch (BadRequestException) {
            throw new NotFoundException("Ce fichier n'existe pas");
        }
        $file_path = $this->getFilePath($id_ce, $field_name, $num);
        $file_name = $this->connecteurFileService->getFileName($id_ce, $field_name, $num);

        header_wrapper('Content-type: ' . mime_content_type($file_path));
        header_wrapper("Content-disposition: attachment; filename=\"$file_name\"");
        header_wrapper('Expires: 0');
        header_wrapper('Cache-Control: must-revalidate, post-check=0,pre-check=0');
        header_wrapper('Pragma: public');
        readfile($file_path);
        exit_wrapper(0);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws ConnecteurException
     * @throws Exception
     */
    private function createConnecteur(int $id_e): array
    {
        $global = $this->getFromRequest('global', null);

        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::EDITION);

        $id_connecteur = $this->getStringFromRequest('id_connecteur');
        $libelle = $this->getStringFromRequest('libelle');

        if ($global === null) {
            $global = $id_e === RootEntity::ID_E ? 1 : 0;
        } elseif (!is_numeric($global) && !is_bool($global)) {
            throw new BadRequestException("La valeur du paramètre global n'est pas valide");
        }

        $id_ce = $this->connecteurCreationService->createFromDefinition(
            $id_connecteur,
            (int)$global,
            $id_e,
            $this->getUserId(),
            $libelle
        );

        return $this->getDetail($id_e, $id_ce);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws Exception
     */
    private function updateLibelle(int $id_e, int $id_ce): array
    {
        $this->getCheckedConnecteurInfo($id_e, $id_ce, DroitType::EDITION);

        $libelle = $this->getStringFromRequest('libelle');
        $id_verrou = $this->getStringFromRequest('id_verrou');
        $frequence_en_minute = $this->getFromRequest(
            'frequence_en_minute',
            ConnecteurModificationService::MINIMUM_FREQUENCY_IN_MINUTES
        );
        if (!\is_numeric($frequence_en_minute) || (int)$frequence_en_minute != $frequence_en_minute) {
            throw new BadRequestException('Le paramètre frequence_en_minute doit être un nombre entier');
        }

        $this->connecteurModificationService->editConnecteurLibelle(
            $id_ce,
            $libelle,
            (int)$frequence_en_minute,
            $id_verrou,
            $id_e,
            $this->getUserId(),
            "Le libellé a été modifié en « $libelle »"
        );

        return $this->getDetail($id_e, $id_ce);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function updateContent(int $id_e, int $id_ce): array
    {
        $this->getCheckedConnecteurInfo($id_e, $id_ce, DroitType::EDITION);

        $this->connecteurModificationService->editConnecteurFormulaire(
            $id_ce,
            new Recuperateur($this->getRequest()),
            $this->getFileUploader(),
            true,
            $id_e,
            $this->getUserId(),
            "Modification du connecteur via l'API"
        );

        $result = $this->getDetail($id_e, $id_ce);
        $result['result'] = self::RESULT_OK;
        return $result;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function updateExternalData(int $id_e, int $id_ce): array
    {
        $field_name = (string)$this->getFromQueryArgs(4);

        $this->getCheckedConnecteurInfo($id_e, $id_ce, DroitType::EDITION);

        $this->connecteurModificationService->addExternalData(
            $id_ce,
            $field_name,
            $this->getUserId(),
            "L'external data $field_name a été modifié via l'API",
            true,
            $this->getRequest()
        );

        return $this->getDetailWithoutCheck($id_e, $id_ce);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws Exception
     */
    private function uploadFile(int $id_e, int $id_ce): array
    {
        $field_name = (string)$this->getFromQueryArgs(4);

        $this->getCheckedConnecteurInfo($id_e, $id_ce, DroitType::EDITION);

        $num = $this->getIntFromQueryArgs(5);
        $file_content = $this->getFileUploader()->getFileContent('file_content')
            ?: $this->getStringFromRequest('file_content');
        $file_name = $this->getFileNameFromRequest() ?? '';

        $this->connecteurModificationService->addFileFromData(
            $id_ce,
            $field_name,
            $file_name,
            $file_content,
            $num,
            $id_e,
            $this->getUserId(),
            "Le fichier $field_name a été modifié via l'API"
        );

        return $this->getDetailWithoutCheck($id_e, $id_ce);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws DonneesFormulaireException
     * @throws FileLockException
     * @throws FileOpenException
     * @throws LogicException
     * @throws JsonException
     * @throws Exception
     */
    private function uploadChunk(int $id_e, int $id_ce): array
    {
        $field_name = (string)$this->getFromQueryArgs(4);

        $this->getCheckedConnecteurInfo($id_e, $id_ce, DroitType::EDITION);

        $num = $this->getIntFromQueryArgs(5);
        $file_name = $this->getFileNameFromRequest();
        if ($field_name === '' || $file_name === null) {
            throw new BadRequestException('Les paramètres field_name et file_name sont obligatoires');
        }

        try {
            $chunkRequest = new ChunkRequest();
        } catch (InvalidArgumentException $e) {
            header_wrapper('HTTP/1.1 400 Bad Request');
            throw new BadRequestException($e->getMessage());
        }
        $chunkRequest->setFileNumber($num);

        try {
            $donneesFormulaireChunkUploadResult = $this->donneesFormulaireChunkUploadService->uploadConnecteurChunk(
                $this->getUserId(),
                $id_ce,
                $field_name,
                $chunkRequest->getRequest(),
                false,
                $num
            );
        } catch (UnrecoverableException $e) {
            throw new BadRequestException($e->getMessage());
        }
        return $this->getChunkUploadResponse($donneesFormulaireChunkUploadResult);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws Exception
     */
    private function executeAction(int $id_e, int $id_ce): array
    {
        $action_name = (string)$this->getFromQueryArgs(4);

        $this->getCheckedConnecteurInfo($id_e, $id_ce, DroitType::ACTION);

        $connecteurActionResult = $this->connecteurActionExecutionService->execute(
            $id_ce,
            $this->getUserId(),
            $action_name,
            true,
            $this->getArrayFromRequest('action_params')
        );

        return [
            'result' => $connecteurActionResult->success,
            'last_message' => $connecteurActionResult->message,
        ];
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws Exception
     */
    private function deleteFile(int $id_e, int $id_ce): array
    {
        $field_name = (string)$this->getFromQueryArgs(4);

        $this->getCheckedConnecteurInfo($id_e, $id_ce, DroitType::EDITION);

        if (!$field_name) {
            throw new Exception('Paramètre manquant');
        }
        $num = $this->getIntFromQueryArgs(5);

        $this->connecteurModificationService->removeFile(
            $id_ce,
            $field_name,
            $num,
            $id_e,
            $this->getUserId(),
            "Le fichier $field_name a été supprimé"
        );
        return ['result' => self::RESULT_OK];
    }
}
