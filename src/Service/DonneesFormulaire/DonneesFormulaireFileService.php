<?php

declare(strict_types=1);

namespace Pastell\Service\DonneesFormulaire;

use ActionExecutorFactory;
use DocumentModificationService;
use DonneesFormulaire;
use DonneesFormulaireException;
use DonneesFormulaireFactory;
use Exception;
use ForbiddenException;
use ModificationAction;
use NotFoundException;
use Pastell\Service\Connecteur\ConnecteurActionService;
use Pastell\Service\Connecteur\ConnecteurInfoService;
use Pastell\Service\Document\DocumentFieldEditabilityService;
use SendFileToBrowser;
use TmpFolder;
use UnrecoverableException;
use ZipArchive;

final class DonneesFormulaireFileService
{
    // The recipient of a secure mail is not a Pastell user
    private const MAILSEC_RECIPIENT_ID_U = 0;

    public function __construct(
        private readonly DonneesFormulaireFactory $donneesFormulaireFactory,
        private readonly ActionExecutorFactory $actionExecutorFactory,
        private readonly DocumentModificationService $documentModificationService,
        private readonly DocumentFieldEditabilityService $documentFieldEditabilityService,
        private readonly ConnecteurInfoService $connecteurInfoService,
        private readonly ConnecteurActionService $connecteurActionService,
        private readonly TmpFolder $tmpFolder,
        private readonly SendFileToBrowser $sendFileToBrowser,
    ) {
    }

    /**
     * @return OnChangeActionResult[]
     * @throws UnrecoverableException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws DonneesFormulaireException
     * @throws Exception
     */
    public function addFileToDocument(
        int $id_e,
        int $id_u,
        string $id_d,
        string $field,
        string $file_name,
        string $file_path,
        ?int $file_num = null,
    ): array {
        $file_num = $this->getFileNum($this->donneesFormulaireFactory->get($id_d), $field, $file_num);
        // Checked beforehand: an exception raised by the modification action then comes from an onchange action
        $this->documentFieldEditabilityService->checkFieldIsEditable($id_e, $id_d, $field);
        try {
            $is_success = (bool) $this->documentModificationService->addFile(
                $id_e,
                $id_u,
                $id_d,
                $field,
                $file_num,
                $file_name,
                $file_path
            );
        } catch (Exception $exception) {
            // A failing onchange action exception is rethrown although the file has been stored
            if ($this->isFileStored($id_d, $field, $file_num, $file_path)) {
                return [new OnChangeActionResult(false, $exception->getMessage())];
            }
            if ($exception instanceof ForbiddenException || $exception instanceof NotFoundException) {
                throw $exception;
            }
            throw new UnrecoverableException($exception->getMessage(), 0, $exception);
        }
        // The modification action concatenates the onchange action messages into its last message
        $message = trim((string) $this->actionExecutorFactory->getLastMessage());
        if ($is_success) {
            return $this->getOnChangeSuccess($message);
        }
        // A failing onchange action returns false although the file has been stored
        if (!$this->isFileStored($id_d, $field, $file_num, $file_path)) {
            throw new UnrecoverableException($message);
        }
        return [new OnChangeActionResult(false, $message)];
    }

    /**
     * @return OnChangeActionResult[]
     */
    private function getOnChangeSuccess(string $message): array
    {
        // Without onchange action message, the last message is the one of the modification action
        if ($message === '' || $message === ModificationAction::ACTION_MESSAGE) {
            return [];
        }
        return [new OnChangeActionResult(true, $message)];
    }

    /**
     * @return OnChangeActionResult[]
     * @throws UnrecoverableException
     * @throws DonneesFormulaireException
     * @throws Exception
     */
    public function addFileToMailsecResponse(
        int $id_e,
        string $id_d,
        string $field,
        string $file_name,
        string $file_path,
    ): array {
        // Like the other fields of the response, the file is saved without the modification action
        $donneesFormulaire = $this->donneesFormulaireFactory->get($id_d);
        // The recipient may only fill in the fields of the response form
        if ($donneesFormulaire->getFormulaire()->getField($field) === false) {
            throw new UnrecoverableException("Champ `$field` inexistant");
        }
        $file_num = $this->getFileNum($donneesFormulaire, $field, null);
        $donneesFormulaire->addFileFromCopy($field, $file_name, $file_path, $file_num);

        $result_list = [];
        foreach ($donneesFormulaire->getOnChangeAction() as $action_name) {
            $is_success = (bool) $this->actionExecutorFactory
                ->executeOnDocument($id_e, self::MAILSEC_RECIPIENT_ID_U, $id_d, $action_name);
            $result_list[] = new OnChangeActionResult(
                $is_success,
                (string) $this->actionExecutorFactory->getLastMessage()
            );
        }
        return $result_list;
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    private function isFileStored(string $id_d, string $field, int $file_num, string $file_path): bool
    {
        // The stored name is not compared: the modification action normalises it
        $stored_file_path = $this->donneesFormulaireFactory->get($id_d)->getFilePath($field, $file_num);
        return file_exists($stored_file_path)
            && sha1_file($stored_file_path) === sha1_file($file_path);
    }

    /**
     * @return OnChangeActionResult[]
     * @throws UnrecoverableException
     * @throws DonneesFormulaireException
     * @throws Exception
     */
    public function addFileToConnecteur(
        int $id_u,
        int $id_ce,
        string $field,
        string $file_name,
        string $file_path,
        ?int $file_num = null,
    ): array {
        $connecteur_info = $this->connecteurInfoService->getInfo($id_ce);
        if ($connecteur_info === null) {
            throw new UnrecoverableException("Le connecteur $id_ce n'existe pas");
        }
        $donneesFormulaire = $this->donneesFormulaireFactory->getConnecteurEntiteFormulaire($id_ce);
        $file_num = $this->getFileNum($donneesFormulaire, $field, $file_num);
        $donneesFormulaire->addFileFromCopy($field, $file_name, $file_path, $file_num);
        $this->connecteurActionService->add(
            (int) $connecteur_info['id_e'],
            $id_u,
            $id_ce,
            '',
            ConnecteurActionService::ACTION_MODIFFIE,
            "Le fichier $field a été modifié"
        );

        $result_list = [];
        foreach ($donneesFormulaire->getOnChangeAction() as $action_name) {
            $is_success = (bool) $this->actionExecutorFactory->executeOnConnecteur($id_ce, $id_u, $action_name);
            $result_list[] = new OnChangeActionResult(
                $is_success,
                (string) $this->actionExecutorFactory->getLastMessage()
            );
        }
        return $result_list;
    }

    /**
     * @throws Exception
     */
    public function sendArchive(
        DonneesFormulaire $donneesFormulaire,
        int $id_e,
        string $id_d_or_ce,
        string $field,
    ): void {
        $tmp_folder = $this->tmpFolder->create();
        try {
            $archive_path = \sprintf('%s/fichier-%s-%s-%s.zip', $tmp_folder, $id_e, $id_d_or_ce, $field);
            $this->createArchive($donneesFormulaire, $field, $archive_path);
            $this->sendFileToBrowser->send($archive_path);
        } finally {
            $this->tmpFolder->delete($tmp_folder);
        }
    }

    /**
     * @throws Exception
     */
    public function createArchive(DonneesFormulaire $donneesFormulaire, string $field, string $archive_path): void
    {
        $zipArchive = new ZipArchive();
        if ($zipArchive->open($archive_path, ZipArchive::CREATE) !== true) {
            throw new Exception("Impossible de créer le fichier d'archive $archive_path");
        }

        $file_name_list = [];
        foreach (array_keys($donneesFormulaire->get($field) ?: []) as $num) {
            $file_path = $donneesFormulaire->getFilePath($field, $num);
            $file_name = $this->getUniqueFileName($donneesFormulaire->getFileName($field, $num), $file_name_list);
            $file_name_list[] = $file_name;
            if (!$zipArchive->addFile($file_path, $file_name)) {
                throw new Exception(
                    "Impossible d'ajouter le fichier $file_path ($file_name) dans l'archive $archive_path"
                );
            }
        }
        $zipArchive->close();
    }

    /**
     * @throws UnrecoverableException
     */
    private function getFileNum(DonneesFormulaire $donneesFormulaire, string $field, ?int $file_num): int
    {
        $formField = $donneesFormulaire->getFormulaire()->getField($field);
        // A field missing from the definition is accepted: its data can be used later, e.g. by a transformation
        if ($formField === false) {
            return $file_num ?? 0;
        }
        if (!$formField->isFile()) {
            throw new UnrecoverableException("Le champ `$field` n'est pas un champ fichier");
        }
        if ($file_num !== null) {
            return $file_num;
        }
        // Without an explicit number, a file is appended to a multiple field
        if ($formField->isMultiple()) {
            return count($donneesFormulaire->get($field) ?: []);
        }
        return 0;
    }

    private function getUniqueFileName(string $file_name, array $file_name_list): string
    {
        $path_parts = pathinfo($file_name);
        $extension = isset($path_parts['extension']) ? '.' . $path_parts['extension'] : '';
        $unique_file_name = $file_name;
        for ($duplicate_num = 2; \in_array($unique_file_name, $file_name_list, true); $duplicate_num++) {
            $unique_file_name = $path_parts['filename'] . '_' . $duplicate_num . $extension;
        }
        return $unique_file_name;
    }
}
