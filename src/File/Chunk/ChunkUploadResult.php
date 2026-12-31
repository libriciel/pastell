<?php

declare(strict_types=1);

namespace Pastell\File\Chunk;

use LogicException;

final class ChunkUploadResult
{
    public function __construct(
        public readonly ChunkUploadStatus $chunkUploadStatus,
        private readonly ?string $file_path = null,
    ) {
    }

    public function isFileComplete(): bool
    {
        return $this->chunkUploadStatus === ChunkUploadStatus::FILE_COMPLETE;
    }

    /**
     * @throws LogicException
     */
    public function getFilePath(): string
    {
        if (!$this->isFileComplete() || $this->file_path === null) {
            throw new LogicException('The file is not complete');
        }
        return $this->file_path;
    }
}
