<?php

use Pastell\Service\Document\DocumentEmailRecipientType;
use Pastell\Service\Document\DocumentEmailService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Droit\DroitService;
use PHPUnit\Framework\Attributes\DataProvider;

class DonneesFormulaireControlerTest extends ControlerTestCase
{
    /**
     * @throws Exception
     */
    public function testDownloadAllAction()
    {
        $tmpFolder = new TmpFolder();
        $tmp_folder = $tmpFolder->create();
        /* ZipArchive ca marche pas avec le workspace émulé en mémoire */
        $this->getObjectInstancier()->setInstance('workspacePath', $tmp_folder);

        $info = $this->createDocument('actes-generique');
        $id_d = $info['id_d'];
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
        $donneesFormulaire->addFileFromCopy(
            'autre_document_attache',
            "vide.pdf",
            __DIR__ . "/../fixtures/vide.pdf",
            0
        );
        $donneesFormulaire->addFileFromCopy(
            'autre_document_attache',
            __DIR__ . "/../fixtures/vide.pdf",
            __DIR__ . "/../fixtures/test_extract_zip_structure/7756W3_9/7756_Bordereau_versement.pdf"
        );

        /** @var DonneesFormulaireControler $documentControler */
        $documentControler = $this->getControlerInstance(DonneesFormulaireControler::class);

        $this->setGetInfo(['id_e' => 1,'id_d' => $info['id_d'],'field' => 'autre_document_attache']);

        $this->expectOutputRegex("#Content-disposition: attachment; filename\*=UTF-8''fichier-1-$id_d-autre_document_attache.zip; filename=fichier-1-$id_d-autre_document_attache.zip#");
        $documentControler->downloadAllAction();
        $tmpFolder->delete($tmp_folder);
    }

    public static function visionneuseProvider(): iterable
    {
        yield 'visionneuseWithDroitLecture' => [
            [DroitService::getDroitFor('helios-generique', DroitType::LECTURE)],
            "#Rapport acquittement#"
        ];
        yield 'visionneuseWithoutDroitLecture' => [
            [DroitService::getDroitFor('helios-generique', DroitType::EDITION)],
            "#KO#"
        ];
    }

    /**
     * @throws DonneesFormulaireException
     * @throws NotFoundException
     */
    #[DataProvider('visionneuseProvider')]
    public function testVisionneuseAction(array $permission, string $expected_regex_output)
    {
        /** @var DonneesFormulaireControler $donneesFormulaireControler */
        $donneesFormulaireControler = $this->getControlerInstance(DonneesFormulaireControler::class);

        $id_d = $this->createDocument("helios-generique")['id_d'];
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
        $donneesFormulaire->addFileFromCopy(
            'fichier_reponse',
            'pes_acquit.xml',
            __DIR__ . "/../module/helios-generique/fixtures/pes_acquit_no_ack.xml"
        );

        $this->authenticateNewUserWithPermission($permission);

        try {
            $this->expectOutputRegex($expected_regex_output);
            $this->setGetInfo(['id_e' => self::ID_E_COL, 'id_d' => $id_d, 'field' => 'fichier_reponse']);
            $donneesFormulaireControler->visionneuseAction();
        } catch (Exception $e) {
        }
    }

    public function testChunkUploadWithoutDroit(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $donneesFormulaireControler = $this->getControlerInstance(DonneesFormulaireControler::class);
        $this->authenticateNewUserWithPermission([]);
        $this->setGetInfo(['id_e' => self::ID_E_COL, 'id_d' => $id_d, 'field' => 'fichier']);

        $this->expectOutputString('KO');
        $this->expectExceptionMessage('Exit called with code 0');
        $donneesFormulaireControler->chunkUploadAction();
    }

    public function testChunkUploadNotModifiable(): void
    {
        $id_d = $this->createDocument('actes-generique')['id_d'];
        $this->getObjectInstancier()->getInstance(ActionChange::class)
            ->addAction($id_d, self::ID_E_COL, 0, 'send-tdt', 'test');
        $donneesFormulaireControler = $this->getControlerInstance(DonneesFormulaireControler::class);
        $this->setGetInfo(['id_e' => self::ID_E_COL, 'id_d' => $id_d, 'field' => 'arrete']);

        $this->expectOutputRegex("/L'action « modification »  n'est pas permise/");
        $this->expectExceptionMessage('Exit called with code 0');
        $donneesFormulaireControler->chunkUploadAction();
    }

    public static function mailsecResponseProvider(): iterable
    {
        yield 'mailsec-bidir' => ['mailsec-bidir'];
        yield 'ls-mailsec-bidir' => ['ls-mailsec-bidir'];
    }

    // The rights are those of the secure mail type, the response type only brings its workflow rules
    #[DataProvider('mailsecResponseProvider')]
    public function testChunkUploadMailsecResponse(string $type): void
    {
        $id_d_reponse = $this->createMailsecResponse($type);
        $donneesFormulaireControler = $this->getMailsecResponseChunkControler($type, $id_d_reponse);

        $this->expectOutputRegex('/csrf_token/');
        $this->expectExceptionMessage('Exit called with code 0');
        try {
            $donneesFormulaireControler->chunkUploadAction();
        } finally {
            $_REQUEST = [];
        }
    }

    public function testChunkUploadTerminatedResponse(): void
    {
        $id_d_reponse = $this->createMailsecResponse('ls-mailsec-bidir');
        $this->getObjectInstancier()->getInstance(ActionChange::class)
            ->addAction($id_d_reponse, self::ID_E_COL, 0, 'termine', 'test');
        $donneesFormulaireControler = $this->getMailsecResponseChunkControler('ls-mailsec-bidir', $id_d_reponse);

        $this->expectOutputRegex('/Le dernier état du document \(termine\) ne permet pas/');
        $this->expectExceptionMessage('Exit called with code 0');
        try {
            $donneesFormulaireControler->chunkUploadAction();
        } finally {
            $_REQUEST = [];
        }
    }

    private function createMailsecResponse(string $type): string
    {
        $documentCreationService = $this->getObjectInstancier()->getInstance(DocumentCreationService::class);
        $id_d = $documentCreationService->createDocumentWithoutAuthorizationChecking(self::ID_E_COL, $type);
        $key = $this->getObjectInstancier()->getInstance(DocumentEmailService::class)
            ->addRecipient($id_d, 'johndoe@example.invalid', DocumentEmailRecipientType::TO);
        $id_de = $this->getObjectInstancier()->getInstance(DocumentEmailSQL::class)->getByKey($key)['id_de'];
        $id_d_reponse = $documentCreationService->createDocumentWithoutAuthorizationChecking(
            self::ID_E_COL,
            "$type-reponse"
        );
        $this->getObjectInstancier()->getInstance(DocumentEmailReponseSQL::class)
            ->addDocumentReponseId($id_de, $id_d_reponse);
        return $id_d_reponse;
    }

    // A Pastell user with the rights of the secure mail type only, testing whether a chunk is already uploaded
    private function getMailsecResponseChunkControler(string $type, string $id_d_reponse): DonneesFormulaireControler
    {
        $donneesFormulaireControler = $this->getControlerInstance(DonneesFormulaireControler::class);
        $this->authenticateNewUserWithPermission([
            DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE),
            DroitService::getDroitFor($type, DroitType::LECTURE),
            DroitService::getDroitFor($type, DroitType::EDITION),
        ]);
        $this->setGetInfo(['id_e' => self::ID_E_COL, 'id_d' => $id_d_reponse, 'field' => 'document_attache']);
        $donneesFormulaireControler->setServerInfo(['REQUEST_METHOD' => 'GET']);
        $_REQUEST = [
            'flowChunkNumber' => 1,
            'flowTotalChunks' => 1,
            'flowCurrentChunkSize' => 3,
            'flowTotalSize' => 3,
            'flowIdentifier' => "chunk-upload-mailsec-response-$id_d_reponse",
            'flowFilename' => 'foo.txt',
        ];
        return $donneesFormulaireControler;
    }

    public function testChunkUploadKeyRefused(): void
    {
        $donneesFormulaireControler = $this->getControlerInstance(DonneesFormulaireControler::class);
        $this->authenticateNewUserWithPermission([]);
        $this->setGetInfo($this->getMailsecResponseParameters());

        $this->expectOutputString('KO');
        $this->expectExceptionMessage('Exit called with code 0');
        $donneesFormulaireControler->chunkUploadAction();
    }

    public function testDownloadAllKeyRefused(): void
    {
        $donneesFormulaireControler = $this->getControlerInstance(DonneesFormulaireControler::class);
        $this->authenticateNewUserWithPermission([]);
        $this->setGetInfo($this->getMailsecResponseParameters());

        $this->expectOutputString('KO');
        $this->expectExceptionMessage('Exit called with code 0');
        $donneesFormulaireControler->downloadAllAction();
    }

    public function testChunkUploadAnonymous(): void
    {
        $id_ce = $this->createConnector('test', 'Test')['id_ce'];
        $donneesFormulaireControler = $this->getControlerInstance(DonneesFormulaireControler::class);
        $this->getObjectInstancier()->getInstance(Authentification::class)->deconnexion();
        $this->setGetInfo(['id_e' => self::ID_E_COL, 'id_ce' => $id_ce, 'field' => 'fichier']);

        $this->expectOutputString('KO');
        $this->expectExceptionMessage('Exit called with code 0');
        $donneesFormulaireControler->chunkUploadAction();
    }

    // The recipient key must be used through the mailsec routes only
    private function getMailsecResponseParameters(): array
    {
        $id_d = $this->createDocument('mailsec-bidir')['id_d'];
        $key = $this->getObjectInstancier()->getInstance(DocumentEmailService::class)
            ->addRecipient($id_d, 'johndoe@example.invalid', DocumentEmailRecipientType::TO);
        $id_de = $this->getObjectInstancier()->getInstance(DocumentEmailSQL::class)->getByKey($key)['id_de'];
        $id_d_reponse = $this->createDocument('test')['id_d'];
        $this->getObjectInstancier()->getInstance(DocumentEmailReponseSQL::class)
            ->addDocumentReponseId($id_de, $id_d_reponse);
        return ['id_e' => self::ID_E_COL, 'id_d' => $id_d_reponse, 'field' => 'fichier', 'key' => $key];
    }
}
