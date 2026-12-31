<?php

declare(strict_types=1);

namespace Pastell\Service\DonneesFormulaire;

use Pastell\File\Chunk\ChunkUploadStatus;

final class DonneesFormulaireChunkUploadResult
{
    public function __construct(
        public readonly ChunkUploadStatus $chunkUploadStatus,
        public readonly array $on_change_action_result_list = [],
    ) {
    }
}
