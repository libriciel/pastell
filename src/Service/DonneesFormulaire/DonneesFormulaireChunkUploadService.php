<?php

declare(strict_types=1);

namespace Pastell\Service\DonneesFormulaire;

use DonneesFormulaireException;
use Exception;
use Flow\FileOpenException;
use Monolog\Logger;
use Pastell\File\Chunk\ChunkUploader;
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
     * Returns an empty list until the last chunk has been received.
     *
     * @throws UnrecoverableException
     * @throws DonneesFormulaireException
     * @throws FileOpenException
     * @throws Exception
     */
    public function uploadChunk(
        int $id_e,
        int $id_u,
        string $id_d,
        int $id_ce,
        string $field,
        string $file_name,
    ): array {
        if (\preg_match('#[^\w-]#', $field)) {
            throw new UnrecoverableException("Champ `$field` incorrect");
        }

        $upload_filepath = \sprintf(
            '%s/%s_%s_%s_%s_%s_%s',
            $this->chunkUploader->getUploadChunkDirectory(),
            $id_e,
            $id_d,
            $id_ce,
            $field,
            time(),
            random_int(0, mt_getrandmax())
        );
        $this->logger->debug(
            \sprintf(
                'Chargement partiel du fichier : %s dans (id_e=%s,id_d=%s,id_ce=%s,field=%s)',
                $upload_filepath,
                $id_e,
                $id_d,
                $id_ce,
                $field
            )
        );

        $onChangeActionResultList = [];
        if ($this->chunkUploader->uploadChunk($upload_filepath)) {
            $onChangeActionResultList = $this->addFile(
                $id_e,
                $id_u,
                $id_d,
                $id_ce,
                $field,
                basename($file_name),
                $upload_filepath
            );
            $this->logger->debug('chargement terminé');
        }

        $this->chunkUploader->pruneChunks();
        return $onChangeActionResultList;
    }

    /**
     * @throws DonneesFormulaireException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function addFile(
        int $id_e,
        int $id_u,
        string $id_d,
        int $id_ce,
        string $field,
        string $file_name,
        string $upload_filepath,
    ): array {
        try {
            if ($id_d !== '') {
                return $this->donneesFormulaireFileService->addFileToDocument(
                    $id_e,
                    $id_u,
                    $id_d,
                    $field,
                    $file_name,
                    $upload_filepath
                );
            }
            return $this->donneesFormulaireFileService->addFileToConnecteur(
                $id_u,
                $id_ce,
                $field,
                $file_name,
                $upload_filepath
            );
        } finally {
            unlink($upload_filepath);
        }
    }
}
