<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\DonneesFormulaire;

use ActionChange;
use DocumentCreationService;
use Exception;
use Flow\Request;
use ForbiddenException;
use Monolog\Logger;
use Pastell\File\Chunk\ChunkUploader;
use Pastell\File\Chunk\ChunkUploadResult;
use Pastell\File\Chunk\ChunkUploadStatus;
use Pastell\Service\Document\DocumentActionService;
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
            $this->getObjectInstancier()->getInstance(DocumentActionService::class),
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
            ->uploadDocumentChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'bad field', $request, false);
    }

    /**
     * @throws Exception
     */
    public function testUploadInvalidFileName(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $request = new Request(['flowFilename' => 'foo/..']);

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Nom de fichier incorrect : "foo/.."');
        $this->getChunkUploadService(false)
            ->uploadDocumentChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier_simple', $request, false);
    }

    /**
     * @throws Exception
     */
    public function testUploadIncompleteChunk(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $request = new Request(['flowFilename' => 'foo.txt']);

        $donneesFormulaireChunkUploadResult = $this->getChunkUploadService(false)
            ->uploadDocumentChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier_simple', $request, false);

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
            ->uploadDocumentChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier_simple', $request, false);

        self::assertSame(ChunkUploadStatus::FILE_COMPLETE, $donneesFormulaireChunkUploadResult->chunkUploadStatus);

        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
        self::assertSame(['foo.txt'], $donneesFormulaire->get('fichier_simple'));
        self::assertSame('bar', $donneesFormulaire->getFileContent('fichier_simple'));
        self::assertSame([], glob($this->tmp_folder . '/*'));
    }

    /**
     * @throws Exception
     */
    public function testUploadNotModifiable(): void
    {
        $id_d = $this->createDocument('actes-generique')['id_d'];
        $this->getObjectInstancier()->getInstance(ActionChange::class)
            ->addAction($id_d, self::ID_E_COL, 0, 'send-tdt', 'test');
        $request = new Request(['flowFilename' => 'foo.pdf']);

        try {
            $this->getChunkUploadService(true)
                ->uploadDocumentChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'arrete', $request, false);
            self::fail('A document which cannot be modified must be refused');
        } catch (ForbiddenException $e) {
            self::assertStringStartsWith("L'action « modification »  n'est pas permise", $e->getMessage());
        }
        self::assertFalse($this->getDonneesFormulaireFactory()->get($id_d)->get('arrete'));
    }

    /**
     * @throws Exception
     */
    public function testUploadNotEditableField(): void
    {
        $id_d = $this->createDocument('actes-generique')['id_d'];
        $this->getObjectInstancier()->getInstance(ActionChange::class)
            ->addAction($id_d, self::ID_E_COL, 0, 'recu-iparapheur', 'test');
        $request = new Request(['flowFilename' => 'foo.pdf']);

        try {
            $this->getChunkUploadService(true)
                ->uploadDocumentChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'arrete', $request, false);
            self::fail('A field which is not editable must be refused');
        } catch (ForbiddenException $e) {
            self::assertSame("Le contenu de arrete n'est pas éditable", $e->getMessage());
        }
        self::assertFalse($this->getDonneesFormulaireFactory()->get($id_d)->get('arrete'));
        self::assertSame([], glob($this->tmp_folder . '/*'));
    }

    /**
     * @throws Exception
     */
    public function testUploadOnChangeException(): void
    {
        $id_d = $this->createDocument('actes-automatique')['id_d'];
        $request = new Request(['flowFilename' => 'foo.txt']);

        $donneesFormulaireChunkUploadResult = $this->getChunkUploadService(true)
            ->uploadDocumentChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'arrete', $request, false);

        self::assertSame(ChunkUploadStatus::FILE_COMPLETE, $donneesFormulaireChunkUploadResult->chunkUploadStatus);
        $onChangeActionResultList = $donneesFormulaireChunkUploadResult->on_change_action_result_list;
        self::assertCount(1, $onChangeActionResultList);
        self::assertFalse($onChangeActionResultList[0]->success);
        self::assertStringStartsWith(
            'Le document foo.txt est au format text/plain',
            $onChangeActionResultList[0]->message
        );
        self::assertSame(['foo.txt'], $this->getDonneesFormulaireFactory()->get($id_d)->get('arrete'));
        self::assertSame([], glob($this->tmp_folder . '/*'));
    }

    /**
     * @throws Exception
     */
    public function testUploadWithFileNum(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
        $donneesFormulaire->addFileFromData('fichier', 'a.txt', 'a', 0);
        $donneesFormulaire->addFileFromData('fichier', 'b.txt', 'b', 1);
        $request = new Request(['flowFilename' => 'C:\\docs\\foo.txt']);

        $this->getChunkUploadService(true)
            ->uploadDocumentChunk(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier', $request, false, 0);

        self::assertSame(
            ['foo.txt', 'b.txt'],
            $this->getDonneesFormulaireFactory()->get($id_d)->get('fichier')
        );
    }

    /**
     * @throws Exception
     */
    public function testUploadConnecteurLastChunk(): void
    {
        $id_ce = (int) $this->createConnector('test', 'Test')['id_ce'];
        $request = new Request(['flowFilename' => 'foo.txt']);

        $donneesFormulaireChunkUploadResult = $this->getChunkUploadService(true)
            ->uploadConnecteurChunk(self::ID_U_ADMIN, $id_ce, 'champs5', $request, false);

        self::assertSame(ChunkUploadStatus::FILE_COMPLETE, $donneesFormulaireChunkUploadResult->chunkUploadStatus);
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->getConnecteurEntiteFormulaire($id_ce);
        self::assertSame('bar', $donneesFormulaire->getFileContent('champs5'));
        self::assertSame([], glob($this->tmp_folder . '/*'));
    }

    /**
     * @throws Exception
     */
    public function testUploadMailsecResponseLastChunk(): void
    {
        $id_d = $this->getObjectInstancier()->getInstance(DocumentCreationService::class)
            ->createDocumentWithoutAuthorizationChecking(self::ID_E_COL, 'ls-mailsec-bidir-reponse');
        $request = new Request(['flowFilename' => 'foo.txt']);

        $donneesFormulaireChunkUploadResult = $this->getChunkUploadService(true)
            ->uploadMailsecResponseChunk(self::ID_E_COL, $id_d, 'document_attache', $request, false);

        self::assertSame(ChunkUploadStatus::FILE_COMPLETE, $donneesFormulaireChunkUploadResult->chunkUploadStatus);
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
        self::assertSame(['foo.txt'], $donneesFormulaire->get('document_attache'));
        self::assertSame('bar', $donneesFormulaire->getFileContent('document_attache'));
        self::assertSame([], glob($this->tmp_folder . '/*'));
    }
}
