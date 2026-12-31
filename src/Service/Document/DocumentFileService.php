<?php

declare(strict_types=1);

namespace Pastell\Service\Document;

use Action;
use DocumentSQL;
use DonneesFormulaireException;
use DonneesFormulaireFactory;
use Exception;
use ForbiddenException;
use JournalEventType;
use NotFoundException;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireFileService;
use Pastell\Service\DonneesFormulaire\OnChangeActionResult;
use Pastell\Service\Journal\JournalEntryService;
use TmpFolder;
use UnrecoverableException;
use UtilisateurSQL;

final class DocumentFileService
{
    private const MAX_FILE_NAME_LENGTH = 80;
    private const TRUNCATED_BASE_NAME_LENGTH = 76;

    public function __construct(
        private readonly DocumentSQL $documentSQL,
        private readonly DonneesFormulaireFactory $donneesFormulaireFactory,
        private readonly UtilisateurSQL $utilisateurSQL,
        private readonly JournalEntryService $journalEntryService,
        private readonly DonneesFormulaireFileService $donneesFormulaireFileService,
        private readonly DocumentActionService $documentActionService,
        private readonly TmpFolder $tmpFolder,
    ) {
    }

    /**
     * @throws UnrecoverableException
     */
    public function getFileToDownload(int $id_e, int $id_u, string $id_d, string $field_name, int $num): DocumentFile
    {
        try {
            $documentFile = $this->getFile($id_e, $id_u, $id_d, $field_name, $num);
        } catch (NotFoundException $e) {
            throw new UnrecoverableException($e->getMessage());
        }
        return new DocumentFile($documentFile->path, $this->truncateFileName($documentFile->name));
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function getFile(int $id_e, int $id_u, string $id_d, string $field_name, int $num): DocumentFile
    {
        $document_info = $this->documentSQL->getInfo($id_d);
        $donneesFormulaire = $this->donneesFormulaireFactory->get($id_d, $document_info['type']);

        $file_name = $donneesFormulaire->get($field_name)[$num] ?? null;
        if ($file_name === null) {
            throw new NotFoundException("Ce fichier n'existe pas");
        }
        $file_name = (string) $file_name;
        $file_path = $donneesFormulaire->getFilePath($field_name, $num);
        if (!file_exists($file_path)) {
            throw new UnrecoverableException("Ce fichier n'existe pas");
        }

        $user_info = $this->utilisateurSQL->getInfo($id_u);
        $user_name = $user_info['prenom'] . ' ' . $user_info['nom'];
        $this->journalEntryService->add(
            JournalEventType::DOCUMENT_CONSULTATION,
            $id_e,
            $id_d,
            'Consulté',
            "$user_name a consulté le document $file_name"
        );

        return new DocumentFile($file_path, $file_name);
    }

    /**
     * @throws NotFoundException
     */
    public function getFileName(string $id_d, string $field_name, int $num): string
    {
        return $this->donneesFormulaireFactory->get($id_d)->getFileName($field_name, $num);
    }

    /**
     * @throws NotFoundException
     */
    public function getFileContent(string $id_d, string $field_name, int $num): string|false
    {
        return $this->donneesFormulaireFactory->get($id_d)->getFileContent($field_name, $num);
    }

    /**
     * @return OnChangeActionResult[]
     * @throws UnrecoverableException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws DonneesFormulaireException
     * @throws Exception
     */
    public function addFileFromContent(
        int $id_e,
        int $id_u,
        string $id_d,
        string $field_name,
        int $num,
        string $file_name,
        string $file_content,
    ): array {
        $this->documentActionService->checkActionPossible($id_e, $id_u, $id_d, Action::MODIFICATION);
        $tmp_folder = $this->tmpFolder->create();
        try {
            $file_path = $tmp_folder . '/tmp_file';
            file_put_contents($file_path, $file_content);
            return $this->donneesFormulaireFileService
                ->addFileToDocument($id_e, $id_u, $id_d, $field_name, $file_name, $file_path, $num);
        } finally {
            $this->tmpFolder->delete($tmp_folder);
        }
    }

    private function truncateFileName(string $file_name): string
    {
        if (mb_strlen($file_name) <= self::MAX_FILE_NAME_LENGTH) {
            return $file_name;
        }
        $extension_position = mb_strrpos($file_name, '.');
        if ($extension_position === false) {
            return mb_substr($file_name, 0, self::MAX_FILE_NAME_LENGTH);
        }
        $base_name = mb_substr($file_name, 0, $extension_position);
        $extension = mb_substr($file_name, $extension_position + 1);
        return mb_substr($base_name, 0, self::TRUNCATED_BASE_NAME_LENGTH) . '.' . $extension;
    }
}
