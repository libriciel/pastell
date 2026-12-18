<?php

declare(strict_types=1);

namespace Pastell\Tests\Controller;

use DocumentActionEntiteSQL;
use DocumentEmailSQL;
use DocumentEmailReponseSQL;
use DonneesFormulaireFactory;
use Mailsec\Kernel;
use MailSecTestHelper;
use PastellTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;
use TmpFolder;

final class RecipientControllerTest extends WebTestCase
{
    private MailSecTestHelper $mailsec;
    private KernelBrowser $client;
    private TmpFolder $tmpFolder;
    private string $tmp_folder;
    private array $chunk_path_list = [];

    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function setUp(): void
    {
        parent::setUp();
        self::ensureKernelShutdown();
        self::$class = null;
        $this->client = self::createClient();
        $this->mailsec = new MailSecTestHelper('MailSecTestHelper');
        $this->tmpFolder = new TmpFolder();
        $this->tmp_folder = $this->tmpFolder->create();
    }

    protected function tearDown(): void
    {
        $this->tmpFolder->delete($this->tmp_folder);
        foreach ($this->chunk_path_list as $chunk_path) {
            if (file_exists($chunk_path)) {
                unlink($chunk_path);
            }
        }
        parent::tearDown();
    }

    public function testIndex(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC,
            MailSecTestHelper::ACTION_MAILSEC_ENVOI_MAIL
        );
        $this->client->request('GET', '/mail/' . $mailsecInfo['key']);

        self::assertResponseIsSuccessful();
        self::assertPageTitleSame('Bourg-en-Bresse - Mail sécurisé - Pastell');
        self::assertStringContainsString('message de test', $this->client->getResponse()->getContent());
    }

    public function testReply(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC_BIDIR,
            MailSecTestHelper::ACTION_MAILSEC_BIDIR_ENVOI_MAIL
        );

        $uri = '/mail/' . $mailsecInfo['key'] . '/reply';
        $this->client->request('GET', $uri);
        self::assertResponseIsSuccessful();
        self::assertPageTitleSame('Bourg-en-Bresse - Réponse à un mail sécurisé - Pastell');
        self::assertStringContainsString('message de test', $this->client->getResponse()->getContent());

        $this->client->submitForm('Enregistrer', [
            'reponse' => 'The reply',
        ]);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertPageTitleSame('Bourg-en-Bresse - Mail sécurisé - Validation de la réponse - Pastell');
        self::assertStringContainsString('The reply', $this->client->getResponse()->getContent());
    }

    public function testGetFile(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC,
            MailSecTestHelper::ACTION_MAILSEC_ENVOI_MAIL
        );
        $donneesFormulaire = $this->mailsec->getObjectInstancier()->getInstance(DonneesFormulaireFactory::class)->get(
            $mailsecInfo['id_d']
        );
        $donneesFormulaire->addFileFromData('document_attache', 'foo.txt', 'bar');
        $this->client->request('GET', '/mail/' . $mailsecInfo['key'] . '/downloadFile?field=document_attache');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename=foo.txt');
    }

    public function testGetMissingFile(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC,
            MailSecTestHelper::ACTION_MAILSEC_ENVOI_MAIL
        );
        $this->client->request('GET', '/mail/' . $mailsecInfo['key'] . '/downloadFile?field=document_attache');

        self::assertResponseRedirects('/mail/' . $mailsecInfo['key']);
        $this->client->followRedirect();
        self::assertStringContainsString('Ce fichier n&#039;existe pas', $this->client->getResponse()->getContent());
    }

    public function testDownloadFilesUnknownField(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC,
            MailSecTestHelper::ACTION_MAILSEC_ENVOI_MAIL
        );
        $this->client->request('GET', '/mail/' . $mailsecInfo['key'] . '/downloadFiles?field=unknown');

        self::assertResponseRedirects('/mail/' . $mailsecInfo['key']);
        $this->client->followRedirect();
        self::assertStringContainsString('Ce fichier n&#039;existe pas', $this->client->getResponse()->getContent());
    }

    public function testChunkUploadWithoutResponse(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC,
            MailSecTestHelper::ACTION_MAILSEC_ENVOI_MAIL
        );
        $this->client->request(
            'GET',
            '/mail/' . $mailsecInfo['key'] . '/chunkUpload',
            $this->getChunkParameters('recipient-controller-test')
        );

        self::assertResponseStatusCodeSame(403);
        self::assertSame('KO', $this->client->getResponse()->getContent());
    }

    public function testChunkUploadMissingChunk(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC_BIDIR,
            MailSecTestHelper::ACTION_MAILSEC_BIDIR_ENVOI_MAIL
        );
        $key = $mailsecInfo['key'];
        $this->client->request('GET', '/mail/' . $key . '/reply');

        $this->client->request(
            'GET',
            '/mail/' . $key . '/chunkUpload',
            $this->getChunkParameters('recipient-controller-missing-chunk')
        );

        self::assertResponseStatusCodeSame(204);
    }

    public function testChunkUploadKeepsUnread(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC_BIDIR,
            MailSecTestHelper::ACTION_MAILSEC_BIDIR_ENVOI_MAIL
        );

        $this->client->request(
            'GET',
            '/mail/' . $mailsecInfo['key'] . '/chunkUpload',
            $this->getChunkParameters('recipient-controller-keeps-unread')
        );

        self::assertResponseStatusCodeSame(204);
        $document_email_info = $this->mailsec->getObjectInstancier()
            ->getInstance(DocumentEmailSQL::class)
            ->getByKey($mailsecInfo['key']);
        self::assertSame(0, $document_email_info['lu']);
    }

    public function testChunkUploadUnsavedChunk(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC_BIDIR,
            MailSecTestHelper::ACTION_MAILSEC_BIDIR_ENVOI_MAIL
        );
        $key = $mailsecInfo['key'];
        $this->client->request('GET', '/mail/' . $key . '/reply');
        $chunk_path = $this->tmp_folder . '/chunk';
        file_put_contents($chunk_path, 'bar');

        // move_uploaded_file() refuses a file that was not uploaded through HTTP POST
        $this->client->request(
            'POST',
            '/mail/' . $key . '/chunkUpload',
            $this->getChunkParameters('recipient-controller-unsaved-chunk'),
            ['file' => new UploadedFile($chunk_path, 'foo.txt', null, null, true)]
        );

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    public function testChunkUploadInvalidField(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC_BIDIR,
            MailSecTestHelper::ACTION_MAILSEC_BIDIR_ENVOI_MAIL
        );

        $this->client->request(
            'GET',
            '/mail/' . $mailsecInfo['key'] . '/chunkUpload',
            ['field' => '<b>field</b>'] + $this->getChunkParameters('recipient-controller-invalid-field')
        );

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        self::assertResponseHeaderSame('Content-Type', 'text/plain; charset=UTF-8');
        self::assertSame('Champ `<b>field</b>` incorrect', $this->client->getResponse()->getContent());
    }

    public function testChunkUploadInvalidChunk(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC_BIDIR,
            MailSecTestHelper::ACTION_MAILSEC_BIDIR_ENVOI_MAIL
        );
        $key = $mailsecInfo['key'];
        $this->client->request('GET', '/mail/' . $key . '/reply');

        $this->client->request(
            'POST',
            '/mail/' . $key . '/chunkUpload',
            $this->getChunkParameters('recipient-controller-invalid-chunk')
        );

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    public function testChunkUpload(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC_BIDIR,
            MailSecTestHelper::ACTION_MAILSEC_BIDIR_ENVOI_MAIL
        );
        $key = $mailsecInfo['key'];
        $this->client->request('GET', '/mail/' . $key . '/reply');
        $id_d_reponse = $this->getResponseDocumentId($key);

        $flow_identifier = 'recipient-controller-test';
        $this->createChunk($flow_identifier);
        $this->client->request(
            'GET',
            '/mail/' . $key . '/chunkUpload',
            ['id_e' => 999, 'id_d' => $mailsecInfo['id_d']] + $this->getChunkParameters($flow_identifier)
        );

        self::assertResponseStatusCodeSame(200);
        self::assertArrayHasKey(
            'csrf_token',
            json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR)
        );
        $donneesFormulaire = $this->mailsec->getObjectInstancier()->getInstance(DonneesFormulaireFactory::class)->get(
            $id_d_reponse
        );
        self::assertSame('foo.txt', $donneesFormulaire->getFileName('document_attache'));
        self::assertSame('bar', $donneesFormulaire->getFileContent('document_attache'));
        self::assertSame(
            'creation',
            $this->mailsec->getObjectInstancier()->getInstance(DocumentActionEntiteSQL::class)
                ->getLastAction(PastellTestCase::ID_E_COL, $id_d_reponse)
        );
    }

    public function testChunkUploadValidatedResponse(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC_BIDIR,
            MailSecTestHelper::ACTION_MAILSEC_BIDIR_ENVOI_MAIL
        );
        $key = $mailsecInfo['key'];
        $this->client->request('GET', '/mail/' . $key . '/reply');
        $id_d_reponse = $this->getResponseDocumentId($key);
        $id_de = $this->mailsec->getObjectInstancier()->getInstance(DocumentEmailSQL::class)->getByKey($key)['id_de'];
        $this->mailsec->getObjectInstancier()->getInstance(DocumentEmailReponseSQL::class)->validateReponse($id_de);

        $flow_identifier = 'recipient-controller-validated-response';
        $chunk_path = $this->createChunk($flow_identifier);
        $this->client->request(
            'GET',
            '/mail/' . $key . '/chunkUpload',
            $this->getChunkParameters($flow_identifier)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        self::assertFileExists($chunk_path);
        $donneesFormulaire = $this->mailsec->getObjectInstancier()->getInstance(DonneesFormulaireFactory::class)->get(
            $id_d_reponse
        );
        self::assertFalse($donneesFormulaire->get('document_attache'));
    }

    public function testChunkUploadWithoutPassword(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC_BIDIR,
            MailSecTestHelper::ACTION_MAILSEC_BIDIR_ENVOI_MAIL
        );
        $key = $mailsecInfo['key'];
        $this->mailsec->getObjectInstancier()
            ->getInstance(DonneesFormulaireFactory::class)
            ->get($mailsecInfo['id_d'])
            ->setTabData(['password' => 'secret', 'password2' => 'secret']);

        $flow_identifier = 'recipient-controller-without-password';
        $chunk_path = $this->createChunk($flow_identifier);
        $this->client->request(
            'GET',
            '/mail/' . $key . '/chunkUpload',
            $this->getChunkParameters($flow_identifier)
        );

        self::assertResponseRedirects('/mail/' . $key . '/password');
        self::assertFileExists($chunk_path);
        $id_de = $this->mailsec->getObjectInstancier()->getInstance(DocumentEmailSQL::class)->getByKey($key)['id_de'];
        self::assertFalse(
            $this->mailsec->getObjectInstancier()->getInstance(DocumentEmailReponseSQL::class)->getDocumentReponseId($id_de)
        );
    }

    public function testDeleteFile(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC_BIDIR,
            MailSecTestHelper::ACTION_MAILSEC_BIDIR_ENVOI_MAIL
        );
        $key = $mailsecInfo['key'];

        $this->client->request('GET', '/mail/' . $key . '/reply');
        $this->client->submitForm('Enregistrer', [
            'reponse' => 'The reply',
        ]);
        $reponseId = $this->getResponseDocumentId($key);

        $donneesFormulaire = $this->mailsec->getObjectInstancier()->getInstance(DonneesFormulaireFactory::class)->get(
            $reponseId
        );
        $donneesFormulaire->addFileFromData('document_attache', 'foo.txt', 'bar');

        self::assertNotFalse($donneesFormulaire->get('document_attache'));
        $this->client->request('GET', '/mail/' . $key . '/deleteFile?field=document_attache&fichier_reponse=true');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $donneesFormulaire = $this->mailsec->getObjectInstancier()->getInstance(DonneesFormulaireFactory::class)->get(
            $reponseId
        );
        self::assertFalse($donneesFormulaire->get('document_attache'));
    }

    public function testPassword(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC,
            MailSecTestHelper::ACTION_MAILSEC_ENVOI_MAIL
        );
        $this->client->request('GET', '/mail/' . $mailsecInfo['key'] . '/password');

        self::assertResponseIsSuccessful();
        self::assertPageTitleSame('Mot de passe Mail sécurisé - Pastell');
        self::assertStringContainsString('Veuillez saisir le mot de passe', $this->client->getResponse()->getContent());
    }

    public function testPasswordPageDoesNotMarkMailAsRead(): void
    {
        $mailsecInfo = $this->mailsec->createMailSec(
            MailSecTestHelper::FLUX_MAILSEC,
            MailSecTestHelper::ACTION_MAILSEC_ENVOI_MAIL
        );
        $this->mailsec->getObjectInstancier()
            ->getInstance(DonneesFormulaireFactory::class)
            ->get($mailsecInfo['id_d'])
            ->setTabData(['password' => 'secret', 'password2' => 'secret']);

        $this->client->request('GET', '/mail/' . $mailsecInfo['key'] . '/password');
        self::assertResponseIsSuccessful();

        $this->client->request('POST', '/mail/' . $mailsecInfo['key'] . '/password', ['password' => 'wrong']);
        self::assertResponseIsSuccessful();

        $documentEmailSQL = $this->mailsec->getObjectInstancier()->getInstance(DocumentEmailSQL::class);
        $info = $documentEmailSQL->getByKey($mailsecInfo['key']);
        self::assertSame(0, $info['lu']);

        $this->client->request('POST', '/mail/' . $mailsecInfo['key'] . '/password', ['password' => 'secret']);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $info = $documentEmailSQL->getByKey($mailsecInfo['key']);
        self::assertSame(1, $info['lu']);
    }

    public function testInvalid(): void
    {
        $this->client->request('GET', '/mail/invalid');
        self::assertResponseIsSuccessful();
        self::assertPageTitleSame('Mail sécurisé invalide - Pastell');
        self::assertStringContainsString(
            'La clé du message ne correspond à aucun mail sécurisé.',
            $this->client->getResponse()->getContent()
        );
    }

    public function testUnavailable(): void
    {
        $this->client->request('GET', '/mail/unavailable');
        self::assertResponseIsSuccessful();
        self::assertPageTitleSame('Mail sécurisé indisponible - Pastell');
        self::assertStringContainsString(
            'Ce mail sécurisé n\'est plus disponible.',
            $this->client->getResponse()->getContent()
        );
    }

    private function getChunkParameters(string $flow_identifier): array
    {
        return [
            'field' => 'document_attache',
            'flowChunkNumber' => 1,
            'flowTotalChunks' => 1,
            'flowCurrentChunkSize' => 3,
            'flowTotalSize' => 3,
            'flowIdentifier' => $flow_identifier,
            'flowFilename' => 'foo.txt',
        ];
    }

    private function createChunk(string $flow_identifier): string
    {
        $upload_chunk_directory = $this->mailsec->getObjectInstancier()->getInstance('upload_chunk_directory');
        $chunk_path = $upload_chunk_directory . '/' . sha1($flow_identifier) . '_1';
        file_put_contents($chunk_path, 'bar');
        $this->chunk_path_list[] = $chunk_path;
        return $chunk_path;
    }

    private function getResponseDocumentId(string $key): string
    {
        $id_de = $this->mailsec->getObjectInstancier()->getInstance(DocumentEmailSQL::class)->getByKey($key)['id_de'];
        return $this->mailsec->getObjectInstancier()
            ->getInstance(DocumentEmailReponseSQL::class)
            ->getDocumentReponseId($id_de);
    }
}
