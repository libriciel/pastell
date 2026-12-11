<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\DonneesFormulaire;

use Exception;
use Flow\Request;
use Monolog\Logger;
use Pastell\File\Chunk\ChunkUploader;
use Pastell\File\Chunk\ChunkUploadResult;
use Pastell\File\Chunk\ChunkUploadStatus;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireChunkUploadService;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireFileService;
use PastellTestCase;
use TmpFolder;
use UnrecoverableException;

final class DonneesFormulaireChunkUploadServiceTest extends PastellTestCase
{
    private TmpFolder $tmpFolder;
    private string $tmp_folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpFolder = new TmpFolder();
        $this->tmp_folder = $this->tmpFolder->create();
    }

    protected function tearDown(): void
    {
        $this->tmpFolder->delete($this->tmp_folder);
        parent::tearDown();
    }

    private function getChunkUploadService(bool $is_last_chunk): DonneesFormulaireChunkUploadService
    {
        $chunkUploadResult = new ChunkUploadResult(ChunkUploadStatus::CHUNK_RECEIVED);
        if ($is_last_chunk) {
            $upload_filepath = $this->tmp_folder . '/foo';
            file_put_contents($upload_filepath, 'bar');
            $chunkUploadResult = new ChunkUploadResult(ChunkUploadStatus::FILE_COMPLETE, $upload_filepath);
        }
        $chunkUploader = $this->createMock(ChunkUploader::class);
        $chunkUploader->method('receiveChunk')->willReturn($chunkUploadResult);

        return new DonneesFormulaireChunkUploadService(
            $chunkUploader,
            $this->getObjectInstancier()->getInstance(DonneesFormulaireFileService::class),
            $this->getObjectInstancier()->getInstance(Logger::class),
        );
    }

    /**
     * @throws Exception
     */
    public function testUploadInvalidField(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $request = new Request(['flowFilename' => 'foo.txt']);

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Champ `bad field` incorrect');
        $this->getChunkUploadService(true)
            ->uploadChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 0, 'bad field', $request, false);
    }

    /**
     * @throws Exception
     */
    public function testUploadIncompleteChunk(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $request = new Request(['flowFilename' => 'foo.txt']);

        $donneesFormulaireChunkUploadResult = $this->getChunkUploadService(false)
            ->uploadChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 0, 'fichier_simple', $request, false);

        self::assertSame(ChunkUploadStatus::CHUNK_RECEIVED, $donneesFormulaireChunkUploadResult->chunkUploadStatus);
        self::assertSame([], $donneesFormulaireChunkUploadResult->on_change_action_result_list);
        self::assertFalse($this->getDonneesFormulaireFactory()->get($id_d)->get('fichier_simple'));
    }

    /**
     * @throws Exception
     */
    public function testUploadLastChunk(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $request = new Request(['flowFilename' => '../foo.txt']);

        $donneesFormulaireChunkUploadResult = $this->getChunkUploadService(true)
            ->uploadChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 0, 'fichier_simple', $request, false);

        self::assertSame(ChunkUploadStatus::FILE_COMPLETE, $donneesFormulaireChunkUploadResult->chunkUploadStatus);

        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
        self::assertSame(['foo.txt'], $donneesFormulaire->get('fichier_simple'));
        self::assertSame('bar', $donneesFormulaire->getFileContent('fichier_simple'));
        self::assertSame([], glob($this->tmp_folder . '/*'));
    }
}
