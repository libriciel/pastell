<?php

declare(strict_types=1);

namespace Pastell\Tests\File\Chunk;

use Exception;
use Flow\Config;
use Flow\Request;
use LogicException;
use Pastell\File\Chunk\ChunkUploader;
use Pastell\File\Chunk\ChunkUploadStatus;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use TmpFolder;

final class ChunkUploaderTest extends TestCase
{
    private TmpFolder $tmpFolder;
    private string $tmp_folder;
    private ChunkUploader $chunkUploader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpFolder = new TmpFolder();
        $this->tmp_folder = $this->tmpFolder->create();
        $this->chunkUploader = new ChunkUploader($this->tmp_folder, new Config(), new Request([]));
    }

    protected function tearDown(): void
    {
        $this->tmpFolder->delete($this->tmp_folder);
        parent::tearDown();
    }

    private function getRequest(int $total_chunks = 1, ?array $file = null): Request
    {
        return new Request(
            [
                'flowChunkNumber' => 1,
                'flowTotalChunks' => $total_chunks,
                'flowCurrentChunkSize' => 3,
                'flowTotalSize' => 3 * $total_chunks,
                'flowIdentifier' => 'foo',
                'flowFilename' => 'foo.txt',
            ],
            $file
        );
    }

    private function createFirstChunk(): void
    {
        file_put_contents($this->tmp_folder . '/' . sha1('foo') . '_1', 'bar');
    }

    /**
     * @throws Exception
     */
    public function testReceiveMissingChunk(): void
    {
        $chunkUploadResult = $this->chunkUploader->receiveChunk($this->getRequest(), true, 1, 'field');

        self::assertSame(ChunkUploadStatus::CHUNK_MISSING, $chunkUploadResult->chunkUploadStatus);
        self::assertSame(Response::HTTP_NO_CONTENT, $chunkUploadResult->chunkUploadStatus->getHttpStatusCode());
        $this->expectException(LogicException::class);
        $chunkUploadResult->getFilePath();
    }

    /**
     * @throws Exception
     */
    public function testReceiveInvalidChunk(): void
    {
        $file = ['tmp_name' => '/nonexistent', 'size' => 3, 'error' => UPLOAD_ERR_PARTIAL];

        $chunkUploadResult = $this->chunkUploader->receiveChunk($this->getRequest(1, $file), false, 1, 'field');

        self::assertSame(ChunkUploadStatus::CHUNK_INVALID, $chunkUploadResult->chunkUploadStatus);
        self::assertSame(Response::HTTP_BAD_REQUEST, $chunkUploadResult->chunkUploadStatus->getHttpStatusCode());
    }

    /**
     * @throws Exception
     */
    public function testReceiveUnsavedChunk(): void
    {
        $chunk_path = $this->tmp_folder . '/chunk';
        file_put_contents($chunk_path, 'bar');
        // move_uploaded_file() refuses a file that was not uploaded through HTTP POST
        $file = ['tmp_name' => $chunk_path, 'size' => 3, 'error' => UPLOAD_ERR_OK];

        $chunkUploadResult = $this->chunkUploader->receiveChunk($this->getRequest(1, $file), false, 1, 'field');

        self::assertSame(ChunkUploadStatus::CHUNK_INVALID, $chunkUploadResult->chunkUploadStatus);
        self::assertFileDoesNotExist($this->tmp_folder . '/' . sha1('foo') . '_1');
    }

    /**
     * @throws Exception
     */
    public function testReceiveIncompleteFile(): void
    {
        $this->createFirstChunk();

        $chunkUploadResult = $this->chunkUploader->receiveChunk($this->getRequest(2), true, 1, 'field');

        self::assertSame(ChunkUploadStatus::CHUNK_RECEIVED, $chunkUploadResult->chunkUploadStatus);
        self::assertFalse($chunkUploadResult->isFileComplete());
        $this->expectException(LogicException::class);
        $chunkUploadResult->getFilePath();
    }

    /**
     * @throws Exception
     */
    public function testReceiveLastChunk(): void
    {
        $this->createFirstChunk();

        $chunkUploadResult = $this->chunkUploader->receiveChunk($this->getRequest(), true, 1, '../field');

        self::assertTrue($chunkUploadResult->isFileComplete());
        $upload_filepath = $chunkUploadResult->getFilePath();
        self::assertSame($this->tmp_folder, \dirname($upload_filepath));
        self::assertStringStartsWith('1_field_', basename($upload_filepath));
        self::assertSame('bar', file_get_contents($upload_filepath));
    }
}
