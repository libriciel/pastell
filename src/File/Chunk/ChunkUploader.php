<?php

namespace Pastell\File\Chunk;

use Exception;
use Flow\Basic;
use Flow\Config;
use Flow\File;
use Flow\FileLockException;
use Flow\FileOpenException;
use Flow\Request;
use Flow\RequestInterface;
use Flow\Uploader;

class ChunkUploader
{
    public function __construct(
        private readonly string $upload_chunk_directory,
        private readonly Config $config,
        private Request $request,
    ) {
        $this->config->setTempDir($this->upload_chunk_directory);
    }

    /**
     * @deprecated 4.1.27 Use ChunkUploader::receiveChunk() instead
     */
    public function setRequest(Request $request): void
    {
        $this->request = $request;
    }

    /**
     * @deprecated 4.1.27 Use ChunkUploader::receiveChunk() instead
     */
    public function getUploadChunkDirectory(): string
    {
        return $this->upload_chunk_directory;
    }

    /**
     * @deprecated 4.1.27 Use ChunkUploader::receiveChunk() instead
     */
    public function getConfig(): Config
    {
        return $this->config;
    }

    /**
     * @deprecated 4.1.27 Use ChunkUploader::receiveChunk() instead
     */
    public function getRequest(): Request
    {
        return $this->request;
    }

    /**
     * @deprecated 4.1.27 Use ChunkUploader::receiveChunk() instead
     * @throws FileLockException
     * @throws FileOpenException
     * @throws Exception
     */
    public function uploadChunk(string $upload_filepath): bool
    {
        return Basic::save($upload_filepath, $this->config, $this->request);
    }

    /**
     * @throws FileLockException
     * @throws FileOpenException
     * @throws Exception
     */
    public function receiveChunk(
        RequestInterface $request,
        bool $is_chunk_test,
        string|int ...$file_name_parts
    ): ChunkUploadResult {
        $file = new File($this->config, $request);
        $chunkUploadStatus = $is_chunk_test ? $this->checkChunk($file) : $this->saveChunk($file);
        $upload_filepath = null;
        if ($chunkUploadStatus === ChunkUploadStatus::CHUNK_RECEIVED) {
            $upload_filepath = $this->saveFile($file, $file_name_parts);
        }
        $this->pruneChunks();

        if ($upload_filepath === null) {
            return new ChunkUploadResult($chunkUploadStatus);
        }
        return new ChunkUploadResult(ChunkUploadStatus::FILE_COMPLETE, $upload_filepath);
    }

    private function checkChunk(File $file): ChunkUploadStatus
    {
        return $file->checkChunk() ? ChunkUploadStatus::CHUNK_RECEIVED : ChunkUploadStatus::CHUNK_MISSING;
    }

    private function saveChunk(File $file): ChunkUploadStatus
    {
        if (!$file->validateChunk()) {
            return ChunkUploadStatus::CHUNK_INVALID;
        }
        $file->saveChunk();
        return $file->checkChunk() ? ChunkUploadStatus::CHUNK_RECEIVED : ChunkUploadStatus::CHUNK_INVALID;
    }

    /**
     * @throws FileLockException
     * @throws FileOpenException
     * @throws Exception
     */
    private function saveFile(File $file, array $file_name_parts): ?string
    {
        if (!$file->validateFile()) {
            return null;
        }
        $upload_filepath = \sprintf(
            '%s/%s_%s_%s',
            $this->upload_chunk_directory,
            \preg_replace('#[^\w-]#', '', implode('_', $file_name_parts)),
            time(),
            random_int(0, mt_getrandmax())
        );
        if (!$file->save($upload_filepath)) {
            return null;
        }
        // The caller of receiveChunk() must delete this file
        return $upload_filepath;
    }

    /**
     * @throws Exception
     * @throws FileOpenException
     */
    public function pruneChunks(): void
    {
        if (random_int(1, 100) === 1) {
            Uploader::pruneChunks($this->upload_chunk_directory);
        }
    }
}
