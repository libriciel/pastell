<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Document;

use ActionExecutorFactory;
use DocumentModificationService;
use DocumentSQL;
use DonneesFormulaireFactory;
use Exception;
use NotFoundException;
use Pastell\File\Chunk\ChunkUploader;
use Pastell\Service\Document\DocumentFileService;
use Pastell\Service\Journal\JournalEntryService;
use PastellTestCase;
use TmpFolder;
use UnrecoverableException;
use UtilisateurSQL;

final class DocumentFileServiceTest extends PastellTestCase
{
    private DocumentFileService $documentFileService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->documentFileService = $this->getObjectInstancier()->getInstance(DocumentFileService::class);
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testGetFileToDownload(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $this->getDonneesFormulaireFactory()->get($id_d)->addFileFromData('fichier_simple', 'foo.txt', 'bar');

        $documentFile = $this->documentFileService
            ->getFileToDownload(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier_simple', 0);

        self::assertSame('foo.txt', $documentFile->name);
        self::assertSame('bar', file_get_contents($documentFile->path));
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testTruncatesLongFileName(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $file_name = str_repeat('a', 90) . '.txt';
        $this->getDonneesFormulaireFactory()->get($id_d)->addFileFromData('fichier_simple', $file_name, 'bar');

        $documentFile = $this->documentFileService
            ->getFileToDownload(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier_simple', 0);

        self::assertSame(str_repeat('a', 76) . '.txt', $documentFile->name);
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function testMissingFile(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Ce fichier n'existe pas");
        $this->documentFileService->getFileToDownload(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier_simple', 0);
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testDownloadsEmptyFileName(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $this->getDonneesFormulaireFactory()->get($id_d)->addFileFromData('fichier_simple', '', 'bar');

        $documentFile = $this->documentFileService
            ->getFileToDownload(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier_simple', 0);

        self::assertSame('', $documentFile->name);
        self::assertSame('bar', file_get_contents($documentFile->path));
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testGetFileKeepsLongName(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $file_name = str_repeat('a', 90) . '.txt';
        $this->getDonneesFormulaireFactory()->get($id_d)->addFileFromData('fichier_simple', $file_name, 'bar');

        $documentFile = $this->documentFileService
            ->getFile(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier_simple', 0);

        self::assertSame($file_name, $documentFile->name);
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function testGetFileUnknownFile(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("Ce fichier n'existe pas");
        $this->documentFileService->getFile(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier_simple', 0);
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testAddFileFromContent(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        $this->documentFileService
            ->addFileFromContent(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier', 0, 'foo.txt', 'bar');

        self::assertSame('foo.txt', $this->documentFileService->getFileName($id_d, 'fichier', 0));
        self::assertSame('bar', $this->documentFileService->getFileContent($id_d, 'fichier', 0));
    }

    /**
     * @throws Exception
     */
    public function testAddFileNotAdded(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $documentModificationService = $this->createMock(DocumentModificationService::class);
        $documentModificationService->method('addFile')->willReturn(false);

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('action already running');
        $this->getDocumentFileService($documentModificationService)
            ->addFileFromContent(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier', 0, 'foo.txt', 'bar');
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testAddFileOnChangeFailure(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
        $documentModificationService = $this->createMock(DocumentModificationService::class);
        $documentModificationService->method('addFile')->willReturnCallback(
            static function ($id_e, $id_u, $id_d, $field, $num, $file_name, $file_path) use ($donneesFormulaire) {
                $donneesFormulaire->addFileFromCopy($field, $file_name, $file_path, $num);
                return false;
            }
        );

        $this->getDocumentFileService($documentModificationService)
            ->addFileFromContent(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier', 0, 'foo.txt', 'bar');

        self::assertSame('foo.txt', $this->documentFileService->getFileName($id_d, 'fichier', 0));
        self::assertSame('bar', $this->documentFileService->getFileContent($id_d, 'fichier', 0));
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testAddFileNormalisedName(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
        $documentModificationService = $this->createMock(DocumentModificationService::class);
        $documentModificationService->method('addFile')->willReturnCallback(
            static function ($id_e, $id_u, $id_d, $field, $num, $file_name, $file_path) use ($donneesFormulaire) {
                $donneesFormulaire->addFileFromCopy($field, trim($file_name), $file_path, $num);
                return false;
            }
        );

        $this->getDocumentFileService($documentModificationService)
            ->addFileFromContent(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier', 0, ' foo.txt ', 'bar');

        self::assertSame('foo.txt', $this->documentFileService->getFileName($id_d, 'fichier', 0));
        self::assertSame('bar', $this->documentFileService->getFileContent($id_d, 'fichier', 0));
    }

    private function getDocumentFileService(
        DocumentModificationService $documentModificationService,
    ): DocumentFileService {
        $actionExecutorFactory = $this->createMock(ActionExecutorFactory::class);
        $actionExecutorFactory->method('getLastMessage')->willReturn('action already running');
        return new DocumentFileService(
            $this->getObjectInstancier()->getInstance(DocumentSQL::class),
            $this->getObjectInstancier()->getInstance(DonneesFormulaireFactory::class),
            $this->getObjectInstancier()->getInstance(UtilisateurSQL::class),
            $this->getObjectInstancier()->getInstance(JournalEntryService::class),
            $documentModificationService,
            $this->getObjectInstancier()->getInstance(TmpFolder::class),
            $this->getObjectInstancier()->getInstance(ChunkUploader::class),
            $actionExecutorFactory,
        );
    }
}
