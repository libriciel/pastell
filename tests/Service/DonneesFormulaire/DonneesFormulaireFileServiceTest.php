<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\DonneesFormulaire;

use ActionChange;
use ActionExecutorFactory;
use DocumentActionEntiteSQL;
use DocumentCreationService;
use DocumentModificationService;
use DonneesFormulaireFactory;
use ForbiddenException;
use ModificationAction;
use Pastell\Service\Connecteur\ConnecteurActionService;
use Pastell\Service\Connecteur\ConnecteurInfoService;
use Pastell\Service\Document\DocumentFieldEditabilityService;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireFileService;
use PastellTestCase;
use SendFileToBrowser;
use TmpFolder;
use UnrecoverableException;
use ZipArchive;

final class DonneesFormulaireFileServiceTest extends PastellTestCase
{
    private const FIXTURE_PATH = __DIR__ . '/../../../test/PHPUnit/fixtures/vide.pdf';

    private function getDonneesFormulaireFileService(): DonneesFormulaireFileService
    {
        return $this->getObjectInstancier()->getInstance(DonneesFormulaireFileService::class);
    }

    public function testAddFileToDocument(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        $onChangeActionResultList = $this->getDonneesFormulaireFileService()->addFileToDocument(
            self::ID_E_COL,
            self::ID_U_ADMIN,
            $id_d,
            'fichier',
            'a.pdf',
            self::FIXTURE_PATH
        );
        $this->getDonneesFormulaireFileService()->addFileToDocument(
            self::ID_E_COL,
            self::ID_U_ADMIN,
            $id_d,
            'fichier',
            'b.pdf',
            self::FIXTURE_PATH
        );

        self::assertSame(['a.pdf', 'b.pdf'], $this->getDonneesFormulaireFactory()->get($id_d)->get('fichier'));
        self::assertSame([], $onChangeActionResultList);
    }

    private function getDonneesFormulaireFileServiceWith(
        DocumentModificationService $documentModificationService,
        string $last_message = 'action already running',
    ): DonneesFormulaireFileService {
        $actionExecutorFactory = $this->createMock(ActionExecutorFactory::class);
        $actionExecutorFactory->method('getLastMessage')->willReturn($last_message);
        return new DonneesFormulaireFileService(
            $this->getObjectInstancier()->getInstance(DonneesFormulaireFactory::class),
            $actionExecutorFactory,
            $documentModificationService,
            $this->getObjectInstancier()->getInstance(DocumentFieldEditabilityService::class),
            $this->getObjectInstancier()->getInstance(ConnecteurInfoService::class),
            $this->getObjectInstancier()->getInstance(ConnecteurActionService::class),
            $this->getObjectInstancier()->getInstance(TmpFolder::class),
            $this->getObjectInstancier()->getInstance(SendFileToBrowser::class),
        );
    }

    public function testAddFileUnknownField(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        $this->getDonneesFormulaireFileService()->addFileToDocument(
            self::ID_E_COL,
            self::ID_U_ADMIN,
            $id_d,
            'inexistant',
            'a.pdf',
            self::FIXTURE_PATH
        );

        self::assertSame(['a.pdf'], $this->getDonneesFormulaireFactory()->get($id_d)->get('inexistant'));
    }

    public function testAddFileWrongField(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Le champ `nom` n'est pas un champ fichier");
        $this->getDonneesFormulaireFileService()->addFileToDocument(
            self::ID_E_COL,
            self::ID_U_ADMIN,
            $id_d,
            'nom',
            'a.pdf',
            self::FIXTURE_PATH
        );
    }

    public function testAddFileNotStored(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $documentModificationService = $this->createMock(DocumentModificationService::class);
        $documentModificationService->method('addFile')->willReturn(false);

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('action already running');
        $this->getDonneesFormulaireFileServiceWith($documentModificationService)->addFileToDocument(
            self::ID_E_COL,
            self::ID_U_ADMIN,
            $id_d,
            'fichier',
            'a.pdf',
            self::FIXTURE_PATH
        );
    }

    public function testOnChangeFailure(): void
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

        $onChangeActionResultList = $this->getDonneesFormulaireFileServiceWith($documentModificationService)
            ->addFileToDocument(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier', 'a.pdf', self::FIXTURE_PATH);

        self::assertSame(['a.pdf'], $this->getDonneesFormulaireFactory()->get($id_d)->get('fichier'));
        self::assertCount(1, $onChangeActionResultList);
        self::assertFalse($onChangeActionResultList[0]->success);
        self::assertSame('action already running', $onChangeActionResultList[0]->message);
    }

    public function testOnChangeSuccessMessage(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $documentModificationService = $this->createMock(DocumentModificationService::class);
        $documentModificationService->method('addFile')->willReturn(true);

        $onChangeActionResultList = $this
            ->getDonneesFormulaireFileServiceWith($documentModificationService, "onchange message\n")
            ->addFileToDocument(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier', 'a.pdf', self::FIXTURE_PATH);

        self::assertCount(1, $onChangeActionResultList);
        self::assertTrue($onChangeActionResultList[0]->success);
        self::assertSame('onchange message', $onChangeActionResultList[0]->message);
    }

    public function testModificationMessageIgnored(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $documentModificationService = $this->createMock(DocumentModificationService::class);
        $documentModificationService->method('addFile')->willReturn(true);

        $onChangeActionResultList = $this
            ->getDonneesFormulaireFileServiceWith($documentModificationService, ModificationAction::ACTION_MESSAGE)
            ->addFileToDocument(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier', 'a.pdf', self::FIXTURE_PATH);

        self::assertSame([], $onChangeActionResultList);
    }

    public function testOnChangeForbiddenException(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
        $documentModificationService = $this->createMock(DocumentModificationService::class);
        $documentModificationService->method('addFile')->willReturnCallback(
            static function ($id_e, $id_u, $id_d, $field, $num, $file_name, $file_path) use ($donneesFormulaire) {
                $donneesFormulaire->addFileFromCopy($field, $file_name, $file_path, $num);
                throw new ForbiddenException('onchange forbidden');
            }
        );

        $onChangeActionResultList = $this->getDonneesFormulaireFileServiceWith($documentModificationService)
            ->addFileToDocument(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier', 'a.pdf', self::FIXTURE_PATH);

        self::assertSame(['a.pdf'], $this->getDonneesFormulaireFactory()->get($id_d)->get('fichier'));
        self::assertCount(1, $onChangeActionResultList);
        self::assertFalse($onChangeActionResultList[0]->success);
        self::assertSame('onchange forbidden', $onChangeActionResultList[0]->message);
    }

    public function testForbiddenNotStored(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $documentModificationService = $this->createMock(DocumentModificationService::class);
        $documentModificationService->method('addFile')->willThrowException(new ForbiddenException('forbidden'));

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('forbidden');
        $this->getDonneesFormulaireFileServiceWith($documentModificationService)
            ->addFileToDocument(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier', 'a.pdf', self::FIXTURE_PATH);
    }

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

        $this->getDonneesFormulaireFileServiceWith($documentModificationService)
            ->addFileToDocument(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'fichier', ' a.pdf ', self::FIXTURE_PATH);

        self::assertSame(['a.pdf'], $this->getDonneesFormulaireFactory()->get($id_d)->get('fichier'));
    }

    public function testOnChangeException(): void
    {
        $id_d = $this->createDocument('actes-automatique')['id_d'];
        $tmpFolder = new TmpFolder();
        $tmp_folder = $tmpFolder->create();
        try {
            file_put_contents("$tmp_folder/a.txt", 'foo');
            $onChangeActionResultList = $this->getDonneesFormulaireFileService()
                ->addFileToDocument(self::ID_E_COL, self::ID_U_ADMIN, $id_d, 'arrete', 'a.txt', "$tmp_folder/a.txt");
        } finally {
            $tmpFolder->delete($tmp_folder);
        }

        self::assertSame(['a.txt'], $this->getDonneesFormulaireFactory()->get($id_d)->get('arrete'));
        self::assertCount(1, $onChangeActionResultList);
        self::assertFalse($onChangeActionResultList[0]->success);
        self::assertStringStartsWith('Le document a.txt est au format text/plain', $onChangeActionResultList[0]->message);
    }

    public function testAddFileToConnecteur(): void
    {
        $id_ce = (int) $this->createConnector('s2low', 'S2low')['id_ce'];

        $onChangeActionResultList = $this->getDonneesFormulaireFileService()->addFileToConnecteur(
            self::ID_U_ADMIN,
            $id_ce,
            'user_certificat',
            'cert.p12',
            self::FIXTURE_PATH
        );

        self::assertSame(
            ['cert.p12'],
            $this->getDonneesFormulaireFactory()->getConnecteurEntiteFormulaire($id_ce)->get('user_certificat')
        );
        self::assertCount(1, $onChangeActionResultList);
        $connecteur_action = $this->getObjectInstancier()->getInstance(ConnecteurActionService::class)
            ->getByIdCe($id_ce)[0];
        self::assertSame(ConnecteurActionService::ACTION_MODIFFIE, $connecteur_action['action']);
        self::assertSame(self::ID_E_COL, (int) $connecteur_action['id_e']);
        self::assertSame('Le fichier user_certificat a été modifié', $connecteur_action['message']);
    }

    public function testConnecteurUnknownField(): void
    {
        $id_ce = (int) $this->createConnector('s2low', 'S2low')['id_ce'];

        $this->getDonneesFormulaireFileService()->addFileToConnecteur(
            self::ID_U_ADMIN,
            $id_ce,
            'inexistant',
            'a.pdf',
            self::FIXTURE_PATH
        );

        self::assertSame(
            ['a.pdf'],
            $this->getDonneesFormulaireFactory()->getConnecteurEntiteFormulaire($id_ce)->get('inexistant')
        );
    }

    public function testAddFileNotEditable(): void
    {
        $id_d = $this->createDocument('actes-generique')['id_d'];
        $this->getObjectInstancier()->getInstance(ActionChange::class)
            ->addAction($id_d, self::ID_E_COL, 0, 'recu-iparapheur', 'test');

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage("Le contenu de arrete n'est pas éditable");
        $this->getDonneesFormulaireFileService()->addFileToDocument(
            self::ID_E_COL,
            self::ID_U_ADMIN,
            $id_d,
            'arrete',
            'a.pdf',
            self::FIXTURE_PATH
        );
    }

    public function testAddFileJournal(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        $this->getDonneesFormulaireFileService()->addFileToDocument(
            self::ID_E_COL,
            self::ID_U_ADMIN,
            $id_d,
            'fichier',
            'a.pdf',
            self::FIXTURE_PATH
        );

        self::assertSame(
            'modification',
            $this->getObjectInstancier()->getInstance(DocumentActionEntiteSQL::class)
                ->getLastAction(self::ID_E_COL, $id_d)
        );
    }

    public function testAddFileToMailsecResponse(): void
    {
        $id_d = $this->getObjectInstancier()->getInstance(DocumentCreationService::class)
            ->createDocumentWithoutAuthorizationChecking(self::ID_E_COL, 'ls-mailsec-bidir-reponse');

        $this->getDonneesFormulaireFileService()->addFileToMailsecResponse(
            self::ID_E_COL,
            $id_d,
            'document_attache',
            'a.pdf',
            self::FIXTURE_PATH
        );
        $this->getDonneesFormulaireFileService()->addFileToMailsecResponse(
            self::ID_E_COL,
            $id_d,
            'document_attache',
            'b.pdf',
            self::FIXTURE_PATH
        );

        self::assertSame(
            ['a.pdf', 'b.pdf'],
            $this->getDonneesFormulaireFactory()->get($id_d)->get('document_attache')
        );
        self::assertSame(
            'creation',
            $this->getObjectInstancier()->getInstance(DocumentActionEntiteSQL::class)
                ->getLastAction(self::ID_E_COL, $id_d)
        );
    }

    public function testMailsecResponseUnknownField(): void
    {
        $id_d = $this->getObjectInstancier()->getInstance(DocumentCreationService::class)
            ->createDocumentWithoutAuthorizationChecking(self::ID_E_COL, 'ls-mailsec-bidir-reponse');

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Champ `inexistant` inexistant');
        $this->getDonneesFormulaireFileService()->addFileToMailsecResponse(
            self::ID_E_COL,
            $id_d,
            'inexistant',
            'a.pdf',
            self::FIXTURE_PATH
        );
    }

    public function testCreateArchiveDuplicateNames(): void
    {
        $tmpFolder = new TmpFolder();
        $tmp_folder = $tmpFolder->create();
        // ZipArchive does not work with the emulated workspace
        $this->getObjectInstancier()->setInstance('workspacePath', $tmp_folder);

        try {
            $id_d = $this->createDocument('test')['id_d'];
            $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
            $donneesFormulaire->addFileFromCopy('fichier', 'a.pdf', self::FIXTURE_PATH, 0);
            $donneesFormulaire->addFileFromCopy('fichier', 'a.pdf', self::FIXTURE_PATH, 1);
            $donneesFormulaire->addFileFromCopy('fichier', 'a.pdf', self::FIXTURE_PATH, 2);

            $this->getDonneesFormulaireFileService()->createArchive($donneesFormulaire, 'fichier', "$tmp_folder/a.zip");
            $zipArchive = new ZipArchive();
            $zipArchive->open("$tmp_folder/a.zip");
            self::assertSame(
                ['a.pdf', 'a_2.pdf', 'a_3.pdf'],
                [$zipArchive->getNameIndex(0), $zipArchive->getNameIndex(1), $zipArchive->getNameIndex(2)]
            );
            $zipArchive->close();
        } finally {
            $tmpFolder->delete($tmp_folder);
        }
    }

    public function testSendArchive(): void
    {
        $tmpFolder = new TmpFolder();
        $tmp_folder = $tmpFolder->create();
        $this->getObjectInstancier()->setInstance('workspacePath', $tmp_folder);

        try {
            $id_d = $this->createDocument('test')['id_d'];
            $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
            $donneesFormulaire->addFileFromCopy('fichier', 'a.pdf', self::FIXTURE_PATH, 0);

            $this->expectOutputRegex('#filename=fichier-' . self::ID_E_COL . "-$id_d-fichier.zip#");
            $this->getDonneesFormulaireFileService()->sendArchive($donneesFormulaire, self::ID_E_COL, $id_d, 'fichier');
        } finally {
            $tmpFolder->delete($tmp_folder);
        }
    }
}
