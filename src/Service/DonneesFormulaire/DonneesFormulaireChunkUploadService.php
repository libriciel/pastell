<?php

declare(strict_types=1);

namespace Pastell\Service\DonneesFormulaire;

use DonneesFormulaireException;
use Exception;
use Flow\FileLockException;
use Flow\FileOpenException;
use Flow\RequestInterface;
use LogicException;
use Monolog\Logger;
use Pastell\File\Chunk\ChunkUploader;
use Pastell\File\Chunk\ChunkUploadStatus;
use UnrecoverableException;

final class DonneesFormulaireChunkUploadService
{
    public function __construct(
        private readonly ChunkUploader $chunkUploader,
        private readonly DonneesFormulaireFileService $donneesFormulaireFileService,
        private readonly Logger $logger,
    ) {
    }

    /**
     * @throws UnrecoverableException
     * @throws DonneesFormulaireException
     * @throws FileLockException
     * @throws FileOpenException
     * @throws LogicException
     * @throws Exception
     */
    public function uploadChunk(
        int $id_e,
        int $id_u,
        string $id_d,
        int $id_ce,
        string $field,
        RequestInterface $request,
        bool $is_chunk_test,
    ): DonneesFormulaireChunkUploadResult {
        if (\preg_match('#[^\w-]#', $field)) {
            throw new UnrecoverableException("Champ `$field` incorrect");
        }

        $this->logger->debug(
            \sprintf(
                'Chargement partiel du fichier dans (id_e=%s,id_d=%s,id_ce=%s,field=%s)',
                $id_e,
                $id_d,
                $id_ce,
                $field
            )
        );
        $chunkUploadResult = $this->chunkUploader->receiveChunk(
            $request,
            $is_chunk_test,
            $id_e,
            $id_d,
            $id_ce,
            $field
        );
        if (!$chunkUploadResult->isFileComplete()) {
            return new DonneesFormulaireChunkUploadResult($chunkUploadResult->chunkUploadStatus);
        }

        $upload_filepath = $chunkUploadResult->getFilePath();
        $this->logger->debug(\sprintf('chargement terminé : %s', $upload_filepath));
        $file_name = basename((string) $request->getFileName());
        try {
            $on_change_action_result_list = $this->addFile(
                $id_e,
                $id_u,
                $id_d,
                $id_ce,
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
     * @throws Exception
     */
    private function addFile(
        int $id_e,
        int $id_u,
        string $id_d,
        int $id_ce,
        string $field,
        string $file_name,
        string $file_path,
    ): array {
        if ($id_d !== '') {
            return $this->donneesFormulaireFileService->addFileToDocument(
                $id_e,
                $id_u,
                $id_d,
                $field,
                $file_name,
                $file_path
            );
        }
        return $this->donneesFormulaireFileService->addFileToConnecteur($id_u, $id_ce, $field, $file_name, $file_path);
    }
}
