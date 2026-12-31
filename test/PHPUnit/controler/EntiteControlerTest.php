<?php

use PHPUnit\Framework\Attributes\DataProvider;
use Pastell\Service\Entite\EntityCreationService;
use Pastell\Service\Entite\EntityType;
use Pastell\Service\Entite\EntityUpdateService;
use Pastell\Service\ImportExportConfig\ExportConfigService;
use Pastell\Service\Utilisateur\UserCreationService;
use Pastell\Service\Utilisateur\UtilisateurRoleService;

class EntiteControlerTest extends ControlerTestCase
{
    /**
     * @var EntiteControler
     */
    private $entiteControler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->entiteControler = $this->getControlerInstance(EntiteControler::class);
    }

    public function testConnecteurAction()
    {
        $this->expectOutputRegex('#Liste des connecteurs globaux#');
        $this->setGetInfo(['global' => 1]);
        $this->entiteControler->connecteurAction();
        $all_connecteur = $this->entiteControler->getViewParameter();
        $this->assertEquals('horodateur-interne', $all_connecteur['all_connecteur'][0]['id_connecteur']);
    }


    public function testUtilisateurAction()
    {
        $this->expectOutputRegex("#Liste des utilisateurs#");
        $this->entiteControler->utilisateurAction();
        $utilisateur_list = $this->entiteControler->getViewParameter()['liste_utilisateur'];
        $this->assertEquals('Pommateau', $utilisateur_list[0]['nom']);
    }

    /**
     * @throws Exception
     */
    public function testDetailAction(): void
    {
        $this->expectOutputRegex('#Bourg-en-Bresse - Informations - Pastell#');

        $this->setGetInfo(['id_e' => 1]);
        $this->entiteControler->_beforeAction();
        $this->entiteControler->detailAction();
        $info = $this->entiteControler->getViewParameter()['entiteExtendedInfo'];
        static::assertSame('Bourg-en-Bresse', $info['denomination']);
    }

    /**
     * @throws Exception
     */
    public function testDetailEntite(): void
    {
        $this->expectOutputRegex('#Informations - Pastell#');

        $this->setGetInfo(['id_e' => 1]);
        $this->entiteControler->_beforeAction();
        $this->entiteControler->detailEntite();
        $info = $this->entiteControler->getViewParameter()['entiteExtendedInfo'];
        static::assertSame('Bourg-en-Bresse', $info['denomination']);
    }

    /**
     * @throws Exception
     */
    public function testDetailEntiteOnRoot(): void
    {
        $this->setGetInfo(['id_e' => 0]);
        $this->entiteControler->_beforeAction();
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("L'entité 0 n'existe pas");
        $this->entiteControler->detailEntite();
    }

    /**
     * @throws Exception
     */
    public function testDetailActionCdgLink(): void
    {
        $id_e_cdg = $this->getObjectInstancier()->getInstance(EntityCreationService::class)
            ->create('CDG', '000000000', EntityType::CENTRE_DE_GESTION->value);
        $this->getObjectInstancier()->getInstance(EntityUpdateService::class)
            ->update(self::ID_E_COL, 'Bourg-en-Bresse', '000000000', EntityType::COLLECTIVITE->value, 0, $id_e_cdg);

        $this->setGetInfo(['id_e' => self::ID_E_COL]);
        $this->entiteControler->_beforeAction();
        ob_start();
        $this->entiteControler->detailAction();
        ob_end_clean();

        static::assertTrue($this->entiteControler->getViewParameter()['entite_lecture_cdg']);
    }

    public function testImportActionDefaultTab(): void
    {
        $this->setGetInfo(['id_e' => self::ID_E_COL]);
        $this->entiteControler->_beforeAction();
        ob_start();
        $this->entiteControler->importAction();
        ob_end_clean();

        $view_parameter = $this->entiteControler->getViewParameter();
        static::assertSame('collectivités', $view_parameter['onglet']);
        static::assertArrayHasKey('allCDG', $view_parameter);
    }

    /**
     * @throws Exception
     */
    public function testDoImportInvalidFile(): void
    {
        $tmpFolder = new TmpFolder();
        $tmp_folder = $tmpFolder->create();
        $file_path = "$tmp_folder/collectivite.csv";
        file_put_contents($file_path, "\n");
        $fileUploader = new FileUploader();
        $fileUploader->setFiles(['csv_col' => ['tmp_name' => $file_path, 'error' => UPLOAD_ERR_OK]]);
        $this->getObjectInstancier()->setInstance(FileUploader::class, $fileUploader);
        $this->setPostInfo(['id_e' => self::ID_E_COL]);

        try {
            $this->expectException(LastErrorException::class);
            $this->expectExceptionMessage('Le format du fichier csv est incorrect.');
            $this->entiteControler->doImportAction();
        } finally {
            $tmpFolder->delete($tmp_folder);
        }
    }

    public function testSupprimerActionWithChild(): void
    {
        $this->setGetInfo(['id_e' => self::ID_E_COL]);

        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("Suppression impossible : l'entité {id_e=1} possède des entités filles");
        $this->entiteControler->supprimerAction();
    }

    public function testExportUtilisateurAction()
    {
        $userCreationService = $this->getObjectInstancier()->getInstance(UserCreationService::class);
        $id_u = $userCreationService->createAccount('other', 'other', 'other@example.invalid', 'other');

        $roleUser = $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class);
        $roleUser->addRole($id_u, 'autre', 0);

        $this->setGetInfo([
            'id_e' => 0,
            'descendance' => 'on',
            'role' => 'admin',
            'search' => ''
        ]);

        ob_start();
        $this->entiteControler->exportUtilisateurAction();
        $result = ob_get_contents();
        ob_end_clean();
        $this->assertMatchesRegularExpression('/3,other,,,other@example.invalid/', $result);
        self::assertStringContainsString('"autre rôle - Entité racine"', $result);

        $this->setGetInfo([
            'id_e' => 0,
            'descendance' => 'on',
            'role_selected' => 'admin',
            'search' => ''
        ]);

        ob_start();
        $this->entiteControler->exportUtilisateurAction();
        $result = ob_get_contents();
        ob_end_clean();

        $this->assertDoesNotMatchRegularExpression('/3,other,,,other@example.invalid/', $result);
    }

    public function testNumberOfUsersIsCorrect()
    {
        $this->setGetInfo([
            'id_e' => 0,
            'descendance' => 'on',
            'role' => 'does not exist',
            'search' => 'eric'
        ]);

        ob_start();
        $this->entiteControler->utilisateurAction();
        ob_end_clean();

        $info = $this->entiteControler->getViewParameter();
        $this->assertEquals(
            0,
            $info['nb_utilisateur']
        );
        $this->assertCount(
            0,
            $info['liste_utilisateur']
        );
    }

    /**
     * @throws Exception
     */
    public function testDisplayEntiteWithRoleOnRootAndChild()
    {
        $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)
            ->addRole(self::ID_U_ADMIN, 'admin', self::ID_E_COL);
        $this->entiteControler->_beforeAction();
        ob_start();
        $this->entiteControler->detailAction();
        ob_end_clean();

        $info = $this->entiteControler->getViewParameter();

        $this->assertSame(1, $info['nbCollectivite']);
        $this->assertCount(1, $info['liste_collectivite']);
    }

    /**
     * @throws UnrecoverableException
     * @throws LastErrorException
     */
    public function testDoEditionAction(): void
    {
        $this->setPostInfo([
            'id_e' => 0,
            'siren' => '000000000',
            'denomination' => 'TEST ENTITIES',
            'type' => 'collectivite',
        ]);
        try {
            $this->entiteControler->_beforeAction();
            $this->entiteControler->doEditionAction();
        } catch (LastMessageException) {
        }

        $info = $this->getObjectInstancier()->getInstance(EntiteSQL::class)->getInfo(3);
        static::assertSame('TEST ENTITIES', $info['denomination']);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws JsonException
     * @throws Exception
     */
    public function testDoExportConfigAction(): void
    {
        $id_e = 1;
        $this->setPostInfo([
            'id_e' => $id_e
        ]);
        $this->getObjectInstancier()->getInstance(ExportConfigService::class)->generatePassword($id_e);

        $this->expectOutputRegex('/Content-type: application\/json;*/');
        $this->entiteControler->doExportConfigAction();
    }

    public function testDoEditionActionWhenModification(): void
    {
        $this->setPostInfo([
            'id_e' => 1,
            'siren' => '000000000',
            'denomination' => 'TEST ENTITIES',
            'type' => 'collectivite',
        ]);
        try {
            $this->entiteControler->_beforeAction();
            $this->entiteControler->doEditionAction();
        } catch (LastMessageException) {
        }

        $info = $this->getObjectInstancier()->getInstance(EntiteSQL::class)->getInfo(1);
        static::assertSame('TEST ENTITIES', $info['denomination']);
    }

    public function testExport(): void
    {
        ob_start();
        $this->entiteControler->exportAction();
        $result = ob_get_contents();
        ob_end_clean();
        static::assertMatchesRegularExpression('/1,000000000,Bourg-en-Bresse,collectivite,"0000-00-00 00:00:00",1,0/', $result);
    }

    public function testDoExportConfigExpired(): void
    {
        $this->getObjectInstancier()->getInstance(MemoryCache::class)->flushAll();
        $this->setPostInfo(['id_e' => self::ID_E_COL]);

        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage('Export impossible : Expiration du mot de passe généré');
        $this->entiteControler->doExportConfigAction();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    #[DataProvider('entityFieldProvider')]
    public function testEditionEscapesInput(string $field): void
    {
        unset($_SESSION[LastMessage::DEFAULT_SESSION_KEY]);
        $_SESSION[LastError::DEFAULT_SESSION_KEY] = 'Erreur';
        $_SESSION['last_post'] = [$field => "'><script>alert(1)</script>"];
        $this->entiteControler->_beforeAction();

        $this->expectOutputRegex("/value='&#039;&gt;&lt;script&gt;/");
        $this->entiteControler->editionAction();
    }

    public static function entityFieldProvider(): array
    {
        return [['denomination'], ['siren'], ['entite_mere']];
    }
}
