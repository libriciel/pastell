<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Document;

use ActionChange;
use Exception;
use NotFoundException;
use Pastell\Service\Document\DocumentFileService;
use PastellTestCase;
use UnrecoverableException;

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
    public function testAddFileNotModifiable(): void
    {
        $id_d = $this->createDocument('actes-generique')['id_d'];
        $this->getObjectInstancier()->getInstance(ActionChange::class)
            ->addAction($id_d, self::ID_E_COL, 0, 'send-tdt', 'test');

        try {
            $this->documentFileService
                ->addFileFromContent(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'arrete', 0, 'foo.pdf', 'bar');
            self::fail('A document which cannot be modified must be refused');
        } catch (UnrecoverableException $e) {
            self::assertStringStartsWith("L'action « modification »  n'est pas permise", $e->getMessage());
        }
        self::assertFalse($this->getDonneesFormulaireFactory()->get($id_d)->get('arrete'));
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testAddFileOnChangeException(): void
    {
        $id_d = $this->createDocument('actes-automatique')['id_d'];

        $onChangeActionResultList = $this->documentFileService
            ->addFileFromContent(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'arrete', 0, 'foo.txt', 'bar');

        self::assertCount(1, $onChangeActionResultList);
        self::assertFalse($onChangeActionResultList[0]->success);
        self::assertSame('foo.txt', $this->documentFileService->getFileName($id_d, 'arrete', 0));
        self::assertSame('bar', $this->documentFileService->getFileContent($id_d, 'arrete', 0));
    }
}
