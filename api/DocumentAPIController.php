<?php

use Flow\FileOpenException;
use Pastell\File\Chunk\ChunkRequest;
use Pastell\File\Chunk\ChunkUploadStatus;
use Pastell\Service\Document\DocumentActionService;
use Pastell\Service\Document\DocumentDeletionService;
use Pastell\Service\Document\DocumentDetailService;
use Pastell\Service\Document\DocumentEmailService;
use Pastell\Service\Document\DocumentFileService;
use Pastell\Service\Document\DocumentInfoService;
use Pastell\Service\Document\DocumentRoleService;
use Pastell\Service\Document\DocumentSearchCriteria;
use Pastell\Service\Document\DocumentSearchService;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\EntityInfoService;

class DocumentAPIController extends BaseAPIController
{
    public function __construct(
        private readonly DocumentSearchService $documentSearchService,
        private readonly DocumentInfoService $documentInfoService,
        private readonly DocumentDetailService $documentDetailService,
        private readonly DocumentRoleService $documentRoleService,
        private readonly DocumentActionService $documentActionService,
        private readonly DocumentFileService $documentFileService,
        private readonly DocumentEmailService $documentEmailService,
        private readonly DocumentCreationService $documentCreationService,
        private readonly DocumentModificationService $documentModificationService,
        private readonly DocumentDeletionService $documentDeletionService,
        private readonly DocumentCount $documentCount,
        private readonly ActionExecutorFactory $actionExecutorFactory,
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
        if ($this->getFromQueryArgs(0) === 'count') {
            return $this->count();
        }

        $id_e = $this->checkedEntite();
        $id_d = $this->getFromQueryArgs(2);
        if ($id_d) {
            return $this->detail($id_e, $id_d);
        }

        $all_id_d = $this->getFromRequest('id_d', 0);
        if ($all_id_d) {
            return $this->getDetailList($id_e, $all_id_d);
        }

        return $this->getDocumentList($id_e);
    }

    /**
     * @deprecated 4.1.26 Use get() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    public function getAll($id_e, $all_id_d)
    {
        return $this->getDetailList((int) $id_e, $all_id_d);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws FileOpenException
     * @throws JsonException
     * @throws Exception
     */
    public function post()
    {
        $id_e = $this->checkedEntite();
        $id_d = $this->getFromQueryArgs(2);
        $type = (string) $this->getFromRequest('type', '');

        if ($id_d) {
            $this->getDocumentInfo($id_e, $id_d);
            return match ($this->getFromQueryArgs(3)) {
                'chunk' => $this->uploadChunk($id_e, $id_d),
                'action' => $this->executeAction($id_e, $id_d),
                default => $this->uploadFile($id_e, $id_d),
            };
        }

        $id_d = $this->documentCreationService->createDocument($id_e, $this->getUserId(), $type);

        $document_detail = $this->internalDetail($id_e, $id_d);
        // Compatibility
        $document_detail['id_d'] = $id_d;
        return $document_detail;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function patch()
    {
        $id_e = $this->checkedEntite();
        $id_d = (string) $this->getFromQueryArgs(2);

        if ($this->getFromQueryArgs(3) === 'externalData') {
            return $this->updateExternalData($id_e, $id_d);
        }

        $this->documentModificationService->modifyDocument(
            $id_e,
            $this->getUserId(),
            $id_d,
            new Recuperateur($this->getRequest()),
            $this->getFileUploader(),
            true
        );
        return $this->getModificationResult($id_e, $id_d);
    }

    /**
     * @deprecated 4.1.26 Use get() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function externalDataAction($id_e, $id_d)
    {
        return $this->getExternalData((int) $id_e, (string) $id_d);
    }

    /**
     * @deprecated 4.1.26 Use patch() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function patchExternalData($id_e, $id_d)
    {
        return $this->updateExternalData((int) $id_e, (string) $id_d);
    }

    /**
     * @deprecated 4.1.26 Use get() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function getFichier($id_e, $id_d)
    {
        return $this->getFile((int) $id_e, (string) $id_d);
    }

    /**
     * @deprecated 4.1.26 Use post() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws BadRequestException
     * @throws JsonException
     * @throws Exception
     */
    public function postFile($id_e, $id_d)
    {
        if ($this->getFromQueryArgs(3) === 'action') {
            return $this->executeAction((int) $id_e, (string) $id_d);
        }
        return $this->uploadFile((int) $id_e, (string) $id_d);
    }

    /**
     * @deprecated 4.1.26 Use get() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function receiveFileAction($id_e, $id_d, $field_name, $file_number)
    {
        return $this->getFileNameAndContent((int) $id_e, (string) $id_d, (string) $field_name, (int) $file_number);
    }

    /**
     * @deprecated 4.1.26 Use post() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function actionAction($id_e, $id_d)
    {
        return $this->executeAction((int) $id_e, (string) $id_d);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    public function delete(): array
    {
        $id_e = $this->checkedEntite();
        $id_d = (string) $this->getFromQueryArgs(2);

        $type = $this->getDocumentInfo($id_e, $id_d)['type'];
        $this->checkDroitFor($id_e, $type, DroitType::EDITION);

        if ($this->getFromQueryArgs(3) === 'file') {
            return $this->deleteFile($id_e, $id_d);
        }

        $deletion_action = $this->documentDeletionService->getDeletionActionName($type);
        $not_possible_reason = $deletion_action === null
            ? ''
            : $this->documentActionService->getActionNotPossibleReason($id_e, $this->getUserId(), $id_d, $deletion_action);
        if ($not_possible_reason !== null) {
            throw new ForbiddenException("La suppression de ce dossier n'est pas permise : $not_possible_reason");
        }

        $this->documentDeletionService->delete($id_d);
        header_wrapper('HTTP/1.1 204 No Content');
        return [];
    }

    /**
     * @deprecated 4.1.26 Use post() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws BadRequestException
     * @throws FileOpenException
     * @throws JsonException
     * @throws Exception
     */
    public function postChunk(string $id_e, string $id_d): array
    {
        return $this->uploadChunk((int) $id_e, $id_d);
    }

    private function getUserId(): int
    {
        return (int) $this->getUtilisateurId();
    }

    /**
     * @throws NotFoundException
     * @throws ForbiddenException
     */
    private function checkedEntite(): int
    {
        $id_e = $this->getFromQueryArgs(0) ?: 0;
        if ($id_e && $this->entityInfoService->getInfo((int) $id_e) === null) {
            throw new NotFoundException("L'entité $id_e n'existe pas");
        }
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);
        return (int) $id_e;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function getDocumentInfo(int $id_e, string $id_d): array
    {
        $document_info = $this->documentInfoService->getInfo($id_d);
        if ($document_info === null || !$this->documentRoleService->getRole($id_e, $id_d)) {
            throw new NotFoundException("Le document $id_d n'appartient pas à l'entité $id_e");
        }
        return $document_info;
    }

    private function resolveTypeDossier(string $id_d, string $type): string
    {
        // A document_email_reponse is checked against the rights on its document_email (#2488)
        return $this->documentEmailService->getDocumentEmailFromIdReponse($id_d)['type'] ?? $type;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    private function getDocumentList(int $id_e): array
    {
        $type = $this->getFromRequest('type');
        $offset = (int) $this->getFromRequest('offset', 0);
        $limit = (int) $this->getFromRequest('limit', 100);
        $search = $this->getFromRequest('search');
        $last_state = $this->getFromRequest('lastetat');
        $last_state_begin = $this->getFromRequest('last_state_begin');
        $last_state_end = $this->getFromRequest('last_state_end');
        $transit_state = $this->getFromRequest('etatTransit');
        $state_begin = $this->getFromRequest('state_begin');
        $state_end = $this->getFromRequest('state_end');
        $not_transit_state = $this->getFromRequest('notEtatTransit');
        $sort = (string) $this->getFromRequest('tri', 'date_dernier_etat');
        $sort_direction = (string) $this->getFromRequest('sens_tri', 'DESC');
        $date_in_fr = (bool) $this->getFromRequest('date_in_fr', false);

        if (!$id_e) {
            throw new Exception('id_e est obligatoire');
        }
        if ($type) {
            $this->checkDroitFor($id_e, $type, DroitType::LECTURE);
        }

        if ($date_in_fr) {
            $last_state_begin = getDateIso($last_state_begin);
            $last_state_end = getDateIso($last_state_end);
            $state_begin = getDateIso($state_begin);
            $state_end = getDateIso($state_end);
        }

        $index_value_list = [];
        if ($type) {
            $index_value_list = $this->documentSearchService->getIndexValuesFromRequest(
                $type,
                $this->getRequest(),
                $date_in_fr
            );
        }

        $document_list = $this->documentSearchService->search(
            new DocumentSearchCriteria(
                allowed_types: $this->getDroitService()->getAllDocumentLecture($this->getUserId(), $id_e),
                id_e: $id_e,
                type: $type,
                search: $search,
                last_actions: $last_state ? explode(',', $last_state) : [],
                last_action_begin: $last_state_begin,
                last_action_end: $last_state_end,
                transit_action: $transit_state,
                transit_begin: $state_begin,
                transit_end: $state_end,
                not_transit_action: $not_transit_state,
                index_values: $index_value_list,
            ),
            $offset,
            $limit,
            $sort,
            $sort_direction
        );

        foreach ($document_list as $i => $document_info) {
            $document_list[$i]['id_e'] = (string) $document_info['id_e'];
            $document_list[$i]['centre_de_gestion'] = (string) $document_info['centre_de_gestion'];
            $document_list[$i]['is_active'] = (bool) $document_info['is_active'];
        }
        return $document_list;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    private function countByEntityFormat(): array
    {
        $id_e = $this->getFromRequest('id_e');
        $type = $this->getFromRequest('type');

        if ($id_e === false || $type === false) {
            throw new Exception('Les paramètres id_e et type sont obligatoires.');
        }

        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);
        $this->checkDroitFor($id_e, $type, DroitType::LECTURE);

        $filter_list = $this->getRequest();
        unset($filter_list['id_e'], $filter_list['type'], $filter_list['api_function'], $filter_list['output']);

        return $this->documentCount->getCountByEntityFormat($id_e, $type, $filter_list);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    private function count(): array
    {
        if ($this->getFromRequest('output', 'detail') === 'simple') {
            return $this->countByEntityFormat();
        }

        $id_e = $this->getFromRequest('id_e');
        $type = $this->getFromRequest('type');
        return $this->documentCount->getAll($this->getUserId(), $id_e, $type);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function detail(int $id_e, string $id_d): mixed
    {
        return match ($this->getFromQueryArgs(3)) {
            'externalData' => $this->getExternalData($id_e, $id_d),
            'file' => $this->getFile($id_e, $id_d),
            default => $this->internalDetail($id_e, $id_d),
        };
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    private function internalDetail(int $id_e, string $id_d): array
    {
        $type = $this->getDocumentInfo($id_e, $id_d)['type'];
        $this->checkDroitFor($id_e, $this->resolveTypeDossier($id_d, $type), DroitType::LECTURE);

        $document_detail = $this->documentDetailService->getDetail($id_e, $this->getUserId(), $id_d);
        // V1 compatibility, must never be used in V2
        $document_detail['action-possible'] = $document_detail['action_possible'];
        return $document_detail;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    private function getDetailList(int $id_e, mixed $all_id_d): array
    {
        if (!\is_array($all_id_d)) {
            throw new Exception('Le paramètre id_d[] ne semble pas valide');
        }

        $max_execution_time = ini_get('max_execution_time');
        $document_detail_list = [];
        foreach ($all_id_d as $id_d) {
            ini_set('max_execution_time', $max_execution_time);
            $document_detail_list[$id_d] = $this->internalDetail($id_e, (string) $id_d);
            $this->documentDetailService->clearCache();
        }
        return $document_detail_list;
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    private function getModificationResult(int $id_e, string $id_d): array
    {
        $validation_error = $this->documentDetailService->getValidationError($id_d);
        return [
            'content' => $this->internalDetail($id_e, $id_d),
            'result' => self::RESULT_OK,
            'formulaire_ok' => $validation_error === null ? 1 : 0,
            'message' => $validation_error ?? '',
        ];
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    private function getExternalData(int $id_e, string $id_d): mixed
    {
        $field_name = (string) $this->getFromQueryArgs(4);

        $type = $this->getDocumentInfo($id_e, $id_d)['type'];
        $this->checkDroitFor($id_e, $type, DroitType::LECTURE);

        return $this->actionExecutorFactory->displayChoice(
            $id_e,
            $this->getUserId(),
            $id_d,
            $this->documentActionService->getChoiceActionName($type, $field_name),
            true,
            $field_name
        );
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function updateExternalData(int $id_e, string $id_d): array
    {
        $field_name = (string) $this->getFromQueryArgs(4);

        $type = $this->getDocumentInfo($id_e, $id_d)['type'];
        $this->checkDroitFor($id_e, $type, DroitType::EDITION);

        $not_possible_reason = $this->documentActionService
            ->getActionNotPossibleReason($id_e, $this->getUserId(), $id_d, Action::MODIFICATION);
        if ($not_possible_reason !== null) {
            throw new ForbiddenException("L'action « modification »  n'est pas permise : $not_possible_reason");
        }

        $this->actionExecutorFactory->goChoice(
            $id_e,
            $this->getUserId(),
            $id_d,
            $this->documentActionService->getChoiceActionName($type, $field_name),
            $field_name,
            true,
            0,
            $this->getRequest()
        );

        $document_detail = $this->internalDetail($id_e, $id_d);
        // V1 compatibility
        $document_detail['result'] = 'ok';
        return $document_detail;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    private function getFile(int $id_e, string $id_d): array
    {
        $field_name = (string) $this->getFromQueryArgs(4);
        $num = (int) $this->getFromQueryArgs(5);
        $is_receive_mode = (bool) $this->getFromRequest('receive');

        $type = $this->getDocumentInfo($id_e, $id_d)['type'];
        $this->checkDroitFor($id_e, $this->resolveTypeDossier($id_d, $type), DroitType::LECTURE);

        if ($is_receive_mode) {
            return $this->getFileNameAndContent($id_e, $id_d, $field_name, $num);
        }

        $documentFile = $this->documentFileService->getFile($id_e, $this->getUserId(), $id_d, $field_name, $num);

        header_wrapper('Content-type: ' . mime_content_type($documentFile->path));
        header_wrapper("Content-disposition: attachment; filename=\"$documentFile->name\"");
        header_wrapper('Expires: 0');
        header_wrapper('Cache-Control: must-revalidate, post-check=0,pre-check=0');
        header_wrapper('Pragma: public');
        readfile($documentFile->path);
        exit_wrapper(0);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function getFileNameAndContent(int $id_e, string $id_d, string $field_name, int $num): array
    {
        $type = $this->getDocumentInfo($id_e, $id_d)['type'];
        $this->checkDroitFor($id_e, $type, DroitType::LECTURE);

        return [
            'file_name' => $this->documentFileService->getFileName($id_d, $field_name, $num),
            'file_content' => $this->documentFileService->getFileContent($id_d, $field_name, $num),
        ];
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws BadRequestException
     * @throws JsonException
     * @throws Exception
     */
    private function uploadFile(int $id_e, string $id_d): array
    {
        $field_name = (string) $this->getFromQueryArgs(4);
        $num = (int) $this->getFromQueryArgs(5);
        $file_name = (string) $this->getFileNameFromRequest();
        $file_content = $this->getFileUploader()->getFileContent('file_content')
            ?: (string) $this->getFromRequest('file_content');

        $type = $this->getDocumentInfo($id_e, $id_d)['type'];
        $this->checkDroitFor($id_e, $type, DroitType::EDITION);

        $not_possible_reason = $this->documentActionService
            ->getActionNotPossibleReason($id_e, $this->getUserId(), $id_d, Action::MODIFICATION);
        if ($not_possible_reason !== null) {
            throw new Exception("L'action « modification »  n'est pas permise");
        }

        $this->documentFileService->addFileFromContent(
            $id_e,
            $this->getUserId(),
            $id_d,
            $field_name,
            $num,
            $file_name,
            $file_content
        );
        return $this->getModificationResult($id_e, $id_d);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws BadRequestException
     * @throws FileOpenException
     * @throws JsonException
     * @throws Exception
     */
    private function uploadChunk(int $id_e, string $id_d): array
    {
        $field_name = $this->getFromQueryArgs(4);
        $num = (int) $this->getFromQueryArgs(5);
        $file_name = $this->getFileNameFromRequest();

        $type = $this->getDocumentInfo($id_e, $id_d)['type'];
        $this->checkDroitFor($id_e, $type, DroitType::EDITION);

        if (!isset($field_name, $file_name)) {
            throw new BadRequestException('Les paramètres field_name et file_name sont obligatoires');
        }

        $not_possible_reason = $this->documentActionService
            ->getActionNotPossibleReason($id_e, $this->getUserId(), $id_d, Action::MODIFICATION);
        if ($not_possible_reason !== null) {
            throw new ForbiddenException("L'action « modification »  n'est pas permise : $not_possible_reason");
        }

        try {
            $chunkRequest = new ChunkRequest();
        } catch (InvalidArgumentException $e) {
            header_wrapper('HTTP/1.1 400 Bad Request');
            throw new BadRequestException($e->getMessage());
        }
        $chunkRequest->setFileNumber($num);

        $chunkUploadStatus = $this->documentFileService->addFileFromChunk(
            $id_e,
            $this->getUserId(),
            $id_d,
            (string) $field_name,
            $num,
            (string) $file_name,
            $chunkRequest->getRequest()
        );
        if ($chunkUploadStatus === ChunkUploadStatus::CHUNK_INVALID) {
            throw new BadRequestException('Morceau de fichier invalide');
        }
        if ($chunkUploadStatus === ChunkUploadStatus::FILE_COMPLETE) {
            header_wrapper('HTTP/1.1 201 Created');
            return ['result' => 'success', 'message' => 'File uploaded'];
        }
        header_wrapper('HTTP/1.1 200 Ok');
        return ['result' => 'success', 'message' => 'Chunk uploaded'];
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function executeAction(int $id_e, string $id_d): array
    {
        $action = (string) $this->getFromQueryArgs(4);
        $recipient_id_e_list = (array) $this->getFromRequest('id_destinataire', []);
        $action_params = (array) $this->getFromRequest('action_params', []);

        $type = $this->getDocumentInfo($id_e, $id_d)['type'];
        $this->checkDroitFor($id_e, $type, DroitType::EDITION);

        $not_possible_reason = $this->documentActionService
            ->getActionNotPossibleReason($id_e, $this->getUserId(), $id_d, $action);
        if ($not_possible_reason !== null) {
            throw new Exception("L'action « $action »  n'est pas permise : $not_possible_reason");
        }

        $message = $this->documentActionService->execute(
            $id_e,
            $this->getUserId(),
            $id_d,
            $action,
            $recipient_id_e_list,
            true,
            $action_params
        );
        return ['result' => true, 'message' => $message];
    }

    /**
     * @throws Exception
     */
    private function deleteFile(int $id_e, string $id_d): array
    {
        $field_name = $this->getFromQueryArgs(4);
        $num = (int) $this->getFromQueryArgs(5);

        $this->documentModificationService->removeFile($id_e, $this->getUserId(), $id_d, $field_name, $num);

        return $this->internalDetail($id_e, $id_d);
    }
}
