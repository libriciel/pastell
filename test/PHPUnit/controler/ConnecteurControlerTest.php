<?php

use ParagonIE\Halite\Alerts\CannotPerformOperation;
use ParagonIE\Halite\Alerts\InvalidDigestLength;
use ParagonIE\Halite\Alerts\InvalidKey;
use ParagonIE\Halite\Alerts\InvalidMessage;
use ParagonIE\Halite\Alerts\InvalidSalt;
use ParagonIE\Halite\Alerts\InvalidType;
use Pastell\Service\Connecteur\ConnecteurActionService;
use Pastell\Service\Connecteur\ConnecteurInfoService;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Security\Csrf\TokenGenerator\UriSafeTokenGenerator;

class ConnecteurControlerTest extends ControlerTestCase
{
    private ConnecteurControler $connecteurControler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connecteurControler = $this->getControlerInstance(ConnecteurControler::class);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function testBefore(): void
    {
        $this->setGetInfo(['id_e' => ""]);
        $this->connecteurControler->_beforeAction();
        $this->assertSame(0, $this->connecteurControler->getViewParameter()['id_e']);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function testEditionActionConnecteurDoesNotExists()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Ce connecteur n'existe pas");
        $this->connecteurControler->editionAction();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function testEditionAction()
    {
        $this->connecteurControler->_beforeAction();
        $this->setGetInfo(['id_ce' => 11]);
        $this->expectOutputRegex("#Connecteur mailsec -\\n(\s*)mailsec :\\n(\s*)Mail securise#");
        $this->connecteurControler->editionAction();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function testEditionLibelleAction()
    {
        $this->setGetInfo(['id_ce' => 11]);
        $this->expectOutputRegex("#Connecteur mailsec - mailsec : Mail securise#");
        $this->connecteurControler->editionLibelleAction();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function testDoEditionLibelleFailed()
    {
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("Ce connecteur n'existe pas");
        $this->connecteurControler->doEditionLibelleAction();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function testEditionActionWhenConnecteurDefinitionDoesNotExists()
    {
        $this->connecteurControler->_beforeAction();
        $connecteurEntiteSQL = $this->getObjectInstancier()->getInstance(ConnecteurEntiteSQL::class);
        $id_ce = $connecteurEntiteSQL->addConnecteur(
            1,
            'not_existing_connecteur',
            'signature',
            'foo',
            0
        );
        $this->setGetInfo(['id_ce' => $id_ce]);
        $this->expectOutputRegex(
            "#Impossible d'afficher les propriétés du connecteur car celui-ci est inconnu sur cette plateforme Pastell#"
        );
        $this->connecteurControler->editionAction();
    }

    public function testWithAPI()
    {
        $connecteurEntiteSQL = $this->getObjectInstancier()->getInstance(ConnecteurEntiteSQL::class);
        $id_ce = $connecteurEntiteSQL->addConnecteur(
            1,
            'not_existing_connecteur',
            'signature',
            'foo',
            0
        );
        $result = $this->getInternalAPI()->patch("/entite/1/connecteur/$id_ce/content/", ["foo" => "bar"]);
        $this->assertEquals('foo', $result['libelle']);
        $this->assertEquals('ok', $result['result']);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws CannotPerformOperation
     * @throws InvalidDigestLength
     * @throws InvalidKey
     * @throws InvalidMessage
     * @throws InvalidSalt
     * @throws InvalidType
     */
    public function testDoExport(): void
    {
        $id_ce = 11;
        $this->setPostInfo([
            'id_ce' => $id_ce
        ]);
        $generator = new UriSafeTokenGenerator();
        $password = $generator->generateToken();
        $this->getObjectInstancier()->getInstance(MemoryCache::class)->store(
            "export_connector_password_$id_ce",
            $password,
            60
        );

        $this->expectOutputRegex('/Content-type: application\/json;*/');
        $this->connecteurControler->doExportAction();
    }

    /**
     * @throws LastErrorException
     * @throws Exception
     */
    public function testDoImport(): void
    {
        $_FILES = [
            'pser' => [
                'error' => UPLOAD_ERR_OK,
                'tmp_name' => __DIR__ . '/fixtures/mailsec_export_12345678.json'
            ]
        ];
        $this->setPostInfo([
            'id_ce' => 11,
            'password' => '12345678',
        ]);

        try {
            $this->connecteurControler->doImportAction();
        } catch (LastMessageException $exception) {
            $site_base = $this->getObjectInstancier()->getInstance('site_base');
            $this->assertSame(
                sprintf(
                    "Redirection vers %s/Connecteur/edition?id_ce=11: Les données du connecteur ont été importées",
                    rtrim($site_base, '/')
                ),
                $exception->getMessage()
            );
        }

        $this->assertSame(
            'test_secure_import@example.org',
            $this->getDonneesFormulaireFactory()
                ->getConnecteurEntiteFormulaire(11)
                ->get('mailsec_reply_to')
        );

        $connecteurActionService = $this->getObjectInstancier()->getInstance(ConnecteurActionService::class);
        $connecteur_action_message = $connecteurActionService->getByIdCe("11")[0]['message'];
        $this->assertEquals("Les données du connecteur ont été importées", $connecteur_action_message);
    }

    /**
     * @throws LastMessageException
     */
    public function testExternalData(): void
    {
        $this->setGetInfo([
            'id_ce' => 11,
            'field' => 'unknown_field',
        ]);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessageMatches("/Le champ unknown_field n'existe pas/");

        $this->connecteurControler->externalDataAction();
    }

    /**
     * @throws LastErrorException
     */
    public function testDoEditionLibelle(): void
    {
        $this->setPostInfo(['id_ce' => 11, 'libelle' => 'foo']);
        try {
            $this->connecteurControler->doEditionLibelleAction();
        } catch (LastMessageException $e) {
            self::assertStringEndsWith('Le connecteur « foo » a été modifié.', $e->getMessage());
        }
        self::assertSame(
            'foo',
            $this->getObjectInstancier()->getInstance(ConnecteurInfoService::class)->getInfo(11)['libelle']
        );
    }

    /**
     * @throws LastMessageException
     */
    public function testDoEditionLibelleEmpty(): void
    {
        $this->setPostInfo(['id_ce' => 11, 'libelle' => '']);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessageMatches('/Le libellé est obligatoire./');
        $this->connecteurControler->doEditionLibelleAction();
    }

    /**
     * @throws LastErrorException
     */
    public function testDoDelete(): void
    {
        $id_ce = (int)$this->createConnector('test', 'to_delete')['id_ce'];
        $this->setPostInfo(['id_ce' => $id_ce]);
        try {
            $this->connecteurControler->doDeleteAction();
        } catch (LastMessageException $e) {
            self::assertStringEndsWith('Le connecteur « to_delete » a été supprimé.', $e->getMessage());
        }
        self::assertNull($this->getObjectInstancier()->getInstance(ConnecteurInfoService::class)->getInfo($id_ce));
    }

    /**
     * @throws LastMessageException
     * @throws Exception
     */
    public function testRecupFileNotFound(): void
    {
        $this->setGetInfo(['id_ce' => 12, 'field' => 'champs5', 'num' => 0]);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessageMatches("/Ce fichier n'existe pas/");
        $this->connecteurControler->recupFileAction();
    }

    /**
     * @throws LastMessageException
     * @throws Exception
     */
    public function testDoNewRootWithoutDroit(): void
    {
        $this->authenticateNewUserWithPermission(['connecteur:edition']);
        $this->setPostInfo(['id_e' => 0, 'global' => 1, 'id_connecteur' => 'test', 'libelle' => 'foo']);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessageMatches("/Vous n'avez pas les droits nécessaires/");
        $this->connecteurControler->doNewAction();
    }

    /**
     * @throws LastMessageException
     */
    public function testDoNewWithoutLibelle(): void
    {
        $this->setPostInfo(['id_e' => self::ID_E_COL, 'global' => 0, 'id_connecteur' => 'test', 'libelle' => '']);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessageMatches('/Le libellé est obligatoire./');
        $this->connecteurControler->doNewAction();
    }

    /**
     * @throws LastErrorException
     */
    public function testAction(): void
    {
        $this->setPostInfo(['id_ce' => 12, 'action' => 'ok']);
        $this->expectException(LastMessageException::class);
        $this->expectExceptionMessageMatches('/OK !/');
        $this->connecteurControler->actionAction();
    }

    /**
     * @throws LastMessageException
     */
    public function testActionFailed(): void
    {
        $this->setPostInfo(['id_ce' => 12, 'action' => 'fail']);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessageMatches('/Fail !/');
        $this->connecteurControler->actionAction();
    }

    /**
     * @throws LastMessageException
     */
    public function testActionNotExists(): void
    {
        $this->setPostInfo(['id_ce' => 12, 'action' => 'foo']);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessageMatches("/L'action foo n'existe pas/");
        $this->connecteurControler->actionAction();
    }

    public static function externalDataActionProvider(): iterable
    {
        yield 'web' => ['doExternalDataAction'];
        yield 'ajax' => ['doExternalDataApiAction'];
    }

    /**
     * @throws Exception
     */
    private function createGlobalPurgeConnector(): int
    {
        $id_ce = (int)$this->createConnector('purge', 'Purge', 0)['id_ce'];
        $connecteurConfig = $this->getConnecteurFactory()->getConnecteurConfig($id_ce);
        $connecteurConfig->setData('entity_id', (string)self::ID_E_COL);
        $connecteurConfig->setData('entity_label', 'Bourg-en-Bresse');
        return $id_ce;
    }

    /**
     * @throws Exception
     */
    #[DataProvider('externalDataActionProvider')]
    public function testExternalDataIsRefusedOnGet(string $action): void
    {
        $id_ce = $this->createGlobalPurgeConnector();
        $params = ['id_ce' => $id_ce, 'field' => 'entity_label', 'entity_id' => 0];
        $this->setGetInfo($params);
        $this->setPostInfo($params);
        $this->connecteurControler->setServerInfo(['REQUEST_METHOD' => 'GET']);

        $message = '';
        ob_start();
        try {
            $this->connecteurControler->$action();
        } catch (Exception $e) {
            $message = $e->getMessage();
        } finally {
            ob_end_clean();
        }

        $connecteurConfig = $this->getConnecteurFactory()->getConnecteurConfig($id_ce);
        static::assertSame((string)self::ID_E_COL, (string)$connecteurConfig->get('entity_id'));
        static::assertSame('Bourg-en-Bresse', $connecteurConfig->get('entity_label'));
        static::assertStringContainsString("Cette action n'est possible que depuis le formulaire", $message);
    }

    /**
     * @throws Exception
     */
    public function testExternalDataIsSavedOnPost(): void
    {
        $id_ce = $this->createGlobalPurgeConnector();
        $params = ['id_ce' => $id_ce, 'field' => 'entity_label', 'entity_id' => self::ID_E_SERVICE];
        $_POST = $params;
        $this->setPostInfo($params);
        $this->connecteurControler->setServerInfo(['REQUEST_METHOD' => 'POST']);

        try {
            $this->connecteurControler->doExternalDataApiAction();
        } finally {
            $_POST = [];
        }

        static::assertSame(
            (string)self::ID_E_SERVICE,
            (string)$this->getConnecteurFactory()->getConnecteurConfig($id_ce)->get('entity_id')
        );
    }
}
