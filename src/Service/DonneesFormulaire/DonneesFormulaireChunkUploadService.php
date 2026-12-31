<?php

declare(strict_types=1);

namespace Pastell\Service\DonneesFormulaire;

use DonneesFormulaireException;
use Exception;
use Flow\FileLockException;
use Flow\FileOpenException;
use Flow\RequestInterface;
use ForbiddenException;
use JsonException;
use LogicException;
use Monolog\Logger;
use NotFoundException;
use Pastell\File\Chunk\ChunkUploader;
use Pastell\File\Chunk\ChunkUploadResult;
use Pastell\File\Chunk\ChunkUploadStatus;
use Pastell\Service\Document\DocumentActionService;
use Pastell\Utilities\FileName;
use UnrecoverableException;

final class DonneesFormulaireChunkUploadService
{
    public function __construct(
        private readonly ChunkUploader $chunkUploader,
        private readonly DonneesFormulaireFileService $donneesFormulaireFileService,
        private readonly DocumentActionService $documentActionService,
        private readonly Logger $logger,
    ) {
    }

    /**
     * @throws UnrecoverableException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws DonneesFormulaireException
     * @throws FileLockException
     * @throws FileOpenException
     * @throws LogicException
     * @throws JsonException
     * @throws Exception
     */
    public function uploadDocumentChunk(
        int $id_e,
        int $id_u,
        string $id_d,
        string $field,
        RequestInterface $request,
        bool $is_chunk_test,
        ?int $file_num = null,
    ): DonneesFormulaireChunkUploadResult {
        $this->documentActionService->checkModificationPossible($id_e, $id_u, $id_d);
        $this->checkField($field);
        $file_name = $this->getFileName($request);
        $chunkUploadResult = $this->receiveChunk($request, $is_chunk_test, [$id_e, $id_d, $field]);
        if (!$chunkUploadResult->isFileComplete()) {
            return new DonneesFormulaireChunkUploadResult($chunkUploadResult->chunkUploadStatus);
        }

        $upload_filepath = $chunkUploadResult->getFilePath();
        try {
            $on_change_action_result_list = $this->donneesFormulaireFileService->addFileToDocument(
                $id_e,
                $id_u,
                $id_d,
                $field,
                $file_name,
                $upload_filepath,
                $file_num
            );
        } finally {
            unlink($upload_filepath);
        }
        return new DonneesFormulaireChunkUploadResult(
            ChunkUploadStatus::FILE_COMPLETE,
            $on_change_action_result_list
        );
    }

    /**
     * @throws UnrecoverableException
     * @throws DonneesFormulaireException
     * @throws FileLockException
     * @throws FileOpenException
     * @throws LogicException
     * @throws JsonException
     * @throws Exception
     */
    public function uploadMailsecResponseChunk(
        int $id_e,
        string $id_d,
        string $field,
        RequestInterface $request,
        bool $is_chunk_test,
    ): DonneesFormulaireChunkUploadResult {
        $this->checkField($field);
        $file_name = $this->getFileName($request);
        $chunkUploadResult = $this->receiveChunk($request, $is_chunk_test, [$id_e, $id_d, $field]);
        if (!$chunkUploadResult->isFileComplete()) {
            return new DonneesFormulaireChunkUploadResult($chunkUploadResult->chunkUploadStatus);
        }

        $upload_filepath = $chunkUploadResult->getFilePath();
        try {
            $on_change_action_result_list = $this->donneesFormulaireFileService->addFileToMailsecResponse(
                $id_e,
                $id_d,
                $field,
                $file_name,
                $upload_filepath
            );
        } finally {
            unlink($upload_filepath);
        }
        return new DonneesFormulaireChunkUploadResult(
            ChunkUploadStatus::FILE_COMPLETE,
            $on_change_action_result_list
        );
    }

    /**
     * @throws UnrecoverableException
     * @throws DonneesFormulaireException
     * @throws FileLockException
     * @throws FileOpenException
     * @throws LogicException
     * @throws JsonException
     * @throws Exception
     */
    public function uploadConnecteurChunk(
        int $id_u,
        int $id_ce,
        string $field,
        RequestInterface $request,
        bool $is_chunk_test,
        ?int $file_num = null,
    ): DonneesFormulaireChunkUploadResult {
        $this->checkField($field);
        $file_name = $this->getFileName($request);
        $chunkUploadResult = $this->receiveChunk($request, $is_chunk_test, [$id_ce, $field]);
        if (!$chunkUploadResult->isFileComplete()) {
            return new DonneesFormulaireChunkUploadResult($chunkUploadResult->chunkUploadStatus);
        }

        $upload_filepath = $chunkUploadResult->getFilePath();
        try {
            $on_change_action_result_list = $this->donneesFormulaireFileService->addFileToConnecteur(
                $id_u,
                $id_ce,
                $field,
                $file_name,
                $upload_filepath,
                $file_num
            );
        } finally {
            unlink($upload_filepath);
        }
        return new DonneesFormulaireChunkUploadResult(
            ChunkUploadStatus::FILE_COMPLETE,
            $on_change_action_result_list
        );
    }

    /**
     * @throws UnrecoverableException
     */
    private function checkField(string $field): void
    {
        if (\preg_match('#[^\w-]#', $field)) {
            throw new UnrecoverableException("Champ `$field` incorrect");
        }
    }

    /**
     * @throws UnrecoverableException
     * @throws JsonException
     */
    private function getFileName(RequestInterface $request): string
    {
        $client_file_name = (string) $request->getFileName();
        $file_name = FileName::getBaseName($client_file_name);
        if (!FileName::isPlainName($file_name)) {
            throw new UnrecoverableException(
                'Nom de fichier incorrect : '
                . \json_encode(
                    $client_file_name,
                    \JSON_THROW_ON_ERROR | \JSON_INVALID_UTF8_SUBSTITUTE | \JSON_UNESCAPED_UNICODE
                    | \JSON_UNESCAPED_SLASHES
                )
            );
        }
        return $file_name;
    }

    /**
     * @throws FileLockException
     * @throws FileOpenException
     * @throws Exception
     */
    private function receiveChunk(
        RequestInterface $request,
        bool $is_chunk_test,
        array $file_name_parts,
    ): ChunkUploadResult {
        $this->logger->debug(\sprintf('Chargement partiel du fichier dans (%s)', implode(',', $file_name_parts)));
        $chunkUploadResult = $this->chunkUploader->receiveChunk($request, $is_chunk_test, ...$file_name_parts);
        if ($chunkUploadResult->isFileComplete()) {
            $this->logger->debug(\sprintf('chargement terminé : %s', $chunkUploadResult->getFilePath()));
        }
        return $chunkUploadResult;
    }
}
