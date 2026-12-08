<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\DonneesFormulaire;

use Exception;
use Monolog\Logger;
use Pastell\File\Chunk\ChunkUploader;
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
        $chunkUploader = $this->createMock(ChunkUploader::class);
        $chunkUploader->method('getUploadChunkDirectory')->willReturn($this->tmp_folder);
        $chunkUploader->method('uploadChunk')->willReturnCallback(
            static function (string $upload_filepath) use ($is_last_chunk): bool {
                if ($is_last_chunk) {
                    file_put_contents($upload_filepath, 'bar');
                }
                return $is_last_chunk;
            }
        );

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

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Champ `bad field` incorrect');
        $this->getChunkUploadService(true)
            ->uploadChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 0, 'bad field', 'foo.txt');
    }

    /**
     * @throws Exception
     */
    public function testUploadIncompleteChunk(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        $onChangeActionResultList = $this->getChunkUploadService(false)
            ->uploadChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 0, 'fichier_simple', 'foo.txt');

        self::assertSame([], $onChangeActionResultList);
        self::assertFalse($this->getDonneesFormulaireFactory()->get($id_d)->get('fichier_simple'));
    }

    /**
     * @throws Exception
     */
    public function testUploadLastChunk(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        $this->getChunkUploadService(true)
            ->uploadChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 0, 'fichier_simple', '../foo.txt');

        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
        self::assertSame(['foo.txt'], $donneesFormulaire->get('fichier_simple'));
        self::assertSame('bar', $donneesFormulaire->getFileContent('fichier_simple'));
        self::assertSame([], glob($this->tmp_folder . '/*'));
    }
}
