<?php

declare(strict_types=1);

namespace Pastell\Service\Document;

use ActionExecutorFactory;
use DocumentModificationService;
use DocumentSQL;
use DonneesFormulaireFactory;
use Exception;
use Flow\FileLockException;
use Flow\FileOpenException;
use Flow\RequestInterface;
use JournalEventType;
use LogicException;
use NotFoundException;
use Pastell\File\Chunk\ChunkUploader;
use Pastell\File\Chunk\ChunkUploadStatus;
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
        private readonly DocumentModificationService $documentModificationService,
        private readonly TmpFolder $tmpFolder,
        private readonly ChunkUploader $chunkUploader,
        private readonly ActionExecutorFactory $actionExecutorFactory,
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

        $file_name = (string) ($donneesFormulaire->get($field_name)[$num] ?? '');
        if ($file_name === '') {
            throw new NotFoundException("Ce fichier n'existe pas");
        }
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
    ): void {
        $tmp_folder = $this->tmpFolder->create();
        try {
            $file_path = $tmp_folder . '/tmp_file';
            file_put_contents($file_path, $file_content);
            $this->addFile($id_e, $id_u, $id_d, $field_name, $num, $file_name, $file_path);
        } finally {
            $this->tmpFolder->delete($tmp_folder);
        }
    }

    /**
     * @throws FileLockException
     * @throws FileOpenException
     * @throws LogicException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function addFileFromChunk(
        int $id_e,
        int $id_u,
        string $id_d,
        string $field_name,
        int $num,
        string $file_name,
        RequestInterface $request,
    ): ChunkUploadStatus {
        $chunkUploadResult = $this->chunkUploader->receiveChunk($request, false, $id_e, $id_d, $field_name);
        if (!$chunkUploadResult->isFileComplete()) {
            return $chunkUploadResult->chunkUploadStatus;
        }
        $upload_file_path = $chunkUploadResult->getFilePath();
        try {
            $this->addFile($id_e, $id_u, $id_d, $field_name, $num, $file_name, $upload_file_path);
        } finally {
            unlink($upload_file_path);
        }
        return ChunkUploadStatus::FILE_COMPLETE;
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function addFile(
        int $id_e,
        int $id_u,
        string $id_d,
        string $field_name,
        int $num,
        string $file_name,
        string $file_path,
    ): void {
        $is_added = $this->documentModificationService
            ->addFile($id_e, $id_u, $id_d, $field_name, $num, $file_name, $file_path);
        // A failing onchange action returns false although the file has been stored
        if (!$is_added && !$this->isFileStored($id_d, $field_name, $num, $file_name, $file_path)) {
            throw new UnrecoverableException((string) $this->actionExecutorFactory->getLastMessage());
        }
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    private function isFileStored(
        string $id_d,
        string $field_name,
        int $num,
        string $file_name,
        string $file_path,
    ): bool {
        $donneesFormulaire = $this->donneesFormulaireFactory->get($id_d);
        $stored_file_path = $donneesFormulaire->getFilePath($field_name, $num);
        return ($donneesFormulaire->get($field_name)[$num] ?? null) === $file_name
            && file_exists($stored_file_path)
            && sha1_file($stored_file_path) === sha1_file($file_path);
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
