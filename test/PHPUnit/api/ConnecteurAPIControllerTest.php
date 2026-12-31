<?php

use Flow\Config;
use Pastell\File\Chunk\ChunkRequest;
use Pastell\Service\Connecteur\ConnecteurActionService;
use Pastell\Service\Utilisateur\UserCreationService;
use Pastell\Service\Utilisateur\UtilisateurRoleService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Droit\DroitService;
use PHPUnit\Framework\Attributes\DataProvider;
use Pastell\Service\Utilisateur\RoleService;

class ConnecteurAPIControllerTest extends PastellTestCase
{
    public function testListAction(): void
    {
        $list = $this->getInternalAPI()->get('/entite/0/connecteur');
        static::assertSame([
            'id_ce' => '10',
            'id_e' => '0',
            'libelle' => 'Horodateur interne par défaut',
            'id_connecteur' => 'horodateur-interne',
            'type' => 'horodateur',
            'frequence_en_minute' => '1',
            'id_verrou' => '',
            'global' => 1,
        ], $list[0]);
    }

    public function testGetBadEntiteConnecteur()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Le connecteur 12 n'appartient pas à l'entité 2");
        $this->getInternalAPI()->get("/entite/2/connecteur/12");
    }

    public function testGetBadEntite()
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("L'entité 42 n'existe pas");
        $this->getInternalAPI()->get("/entite/42/connecteur");
    }

    public function testCreate(): void
    {
        $info = $this->getInternalAPI()->post(
            '/entite/1/connecteur',
            ['libelle' => 'Connecteur de test','id_connecteur' => 'test']
        );
        static::assertSame(
            [
                'id_ce' => '14',
                'id_e' => '1',
                'libelle' => 'Connecteur de test',
                'id_connecteur' => 'test',
                'type' => 'test',
                'frequence_en_minute' => '1',
                'id_verrou' => '',
                'global' => 0,
                'data' => [],
                'action-possible' => [
                    'ok',
                    'fail',
                    'une_action_auto',
                    'une_action_long_auto',
                    'une_action_auto_fail',
                ],
            ],
            $info
        );

        $connecteurActionService = $this->getObjectInstancier()->getInstance(ConnecteurActionService::class);
        $connecteur_action_message = $connecteurActionService->getByIdCe($info['id_ce'])[0]['message'];
        static::assertSame('Le connecteur test « Connecteur de test » a été créé', $connecteur_action_message);
    }

    public function testCreateWithoutLibelle()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Le libellé est obligatoire.");
        $this->getInternalAPI()->post(
            "/entite/1/connecteur",
            ['libelle' => '','id_connecteur' => 'test']
        );
    }

    public function testCreateWithNonNumericGlobal(): void
    {
        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessage("La valeur du paramètre global n'est pas valide");
        $this->getInternalAPI()->post(
            '/entite/0/connecteur',
            ['libelle' => 'Horodateur', 'id_connecteur' => 'horodateur-interne', 'global' => 'true']
        );
    }

    public function testCreateGlobal(): void
    {
        $info = $this->getInternalAPI()->post(
            '/entite/0/connecteur',
            ['libelle' => 'Test','id_connecteur' => 'test']
        );
        static::assertSame(
            [
                'id_ce' => '14',
                'id_e' => '0',
                'libelle' => 'Test',
                'id_connecteur' => 'test',
                'type' => 'test',
                'frequence_en_minute' => '1',
                'id_verrou' => '',
                'global' => 1,
                'data' => [],
                'action-possible' => [
                    'ok',
                    'fail',
                ],
            ],
            $info
        );
    }

    public static function invalidGlobalFlagProvider(): iterable
    {
        yield 'entity' => [1];
        yield 'root' => [0];
    }

    #[DataProvider('invalidGlobalFlagProvider')]
    public function testCreateWithInvalidGlobalFlag(int $entityId): void
    {
        try {
            $this->getInternalAPI()->post(
                "/entite/$entityId/connecteur",
                ['libelle' => 'Purge', 'id_connecteur' => 'purge', 'global' => '2']
            );
            static::fail('The connector must not be created');
        } catch (ConnecteurException $e) {
            static::assertSame(
                "La valeur « 2 » n'est pas valide pour un connecteur global",
                $e->getMessage()
            );
        }
        static::assertSame(
            0,
            (int)$this->getSQLQuery()->queryOne(
                "SELECT count(*) FROM connecteur_entite WHERE id_connecteur = 'purge'"
            )
        );
    }

    public function testCreateWithExplicitGlobalFlag(): void
    {
        $info = $this->getInternalAPI()->post(
            '/entite/1/connecteur',
            ['libelle' => 'Purge', 'id_connecteur' => 'purge', 'global' => '0']
        );
        static::assertSame(0, $info['global']);
        $info = $this->getInternalAPI()->post(
            '/entite/0/connecteur',
            ['libelle' => 'Purge', 'id_connecteur' => 'purge', 'global' => '1']
        );
        static::assertSame(1, $info['global']);
    }

    public function testCreateNotExist()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Aucun connecteur du type « foo »");
        $this->getInternalAPI()->post(
            "/entite/1/connecteur",
            ['libelle' => 'Connecteur de test','id_connecteur' => 'foo']
        );
    }

    public function testDelete(): void
    {
        $info = $this->getInternalAPI()->delete('/entite/1/connecteur/12');
        static::assertSame(['result' => 'ok'], $info);
    }

    public function testDeleteNotExist()
    {
        $this->expectException("Exception");
        $this->expectExceptionMessage("Ce connecteur n'existe pas.");
        $this->getInternalAPI()->delete("/entite/1/connecteur/42");
    }

    public function testDeleteUsed()
    {
        $this->expectException("Exception");
        $this->expectExceptionMessage("Ce connecteur est utilisé par des flux :  actes-generique");
        $this->getInternalAPI()->delete("/entite/1/connecteur/1");
    }

    public function testEdit(): void
    {
        $info = $this->getInternalAPI()->post(
            '/entite/1/connecteur',
            ['libelle' => 'Connecteur de test','id_connecteur' => 'test']
        );
        static::assertSame('Connecteur de test', $info['libelle']);
        $id_ce = $info['id_ce'];
        $info = $this->getInternalAPI()->patch("/entite/1/connecteur/$id_ce", ['libelle' => 'bar']);
        static::assertSame(
            [
                'id_ce' => '14',
                'id_e' => '1',
                'libelle' => 'bar',
                'id_connecteur' => 'test',
                'type' => 'test',
                'frequence_en_minute' => '1',
                'id_verrou' => '',
                'global' => 0,
                'data' => [],
                'action-possible' => [
                    'ok',
                    'fail',
                    'une_action_auto',
                    'une_action_long_auto',
                    'une_action_auto_fail',
                ],
            ],
            $info
        );

        $connecteurActionService = $this->getObjectInstancier()->getInstance(ConnecteurActionService::class);
        $connecteur_action_message = $connecteurActionService->getByIdCe($id_ce)[0]['message'];
        static::assertSame('Le libellé a été modifié en « bar »', $connecteur_action_message);
    }

    public function testEditNotExist()
    {
        $this->expectException("Exception");
        $this->expectExceptionMessage("Ce connecteur n'existe pas.");
        $this->getInternalAPI()->patch("/entite/1/connecteur/42", ['libelle' => 'bar']);
    }

    public function testEditNotLibelle()
    {
        $this->expectException("Exception");
        $this->expectExceptionMessage("Le libellé est obligatoire.");
        $this->getInternalAPI()->patch("/entite/1/connecteur/12", ['libelle' => '']);
    }

    public function testEditLibelleZero(): void
    {
        $connecteur_info = $this->getInternalAPI()->patch('/entite/1/connecteur/12', ['libelle' => '0']);
        self::assertSame('0', $connecteur_info['libelle']);
    }

    public function testEditContentAction(): void
    {
        $info = $this->getInternalAPI()->patch('/entite/1/connecteur/12/content', ['champs1' => 'foo']);
        static::assertSame(
            [
                'id_ce' => '12',
                'id_e' => '1',
                'libelle' => 'connecteur non associé',
                'id_connecteur' => 'test',
                'type' => 'test',
                'frequence_en_minute' => '1',
                'id_verrou' => '',
                'global' => 0,
                'data' => [
                    'champs1' => 'foo',
                ],
                'action-possible' => [
                    'ok',
                    'fail',
                    'une_action_auto',
                    'une_action_long_auto',
                    'une_action_auto_fail',
                ],
                'result' => 'ok',
            ],
            $info
        );
        $id_ce = $info['id_ce'];
        $connecteurActionService = $this->getObjectInstancier()->getInstance(ConnecteurActionService::class);
        $connecteur_action_message = $connecteurActionService->getByIdCe($id_ce)[0]['message'];
        static::assertSame("Modification du connecteur via l'API", $connecteur_action_message);
    }

    public function testEditContentOnChangeAction(): void
    {
        $info = $this->getInternalAPI()->patch('/entite/1/connecteur/12/content', ['champs3' => 'foo']);
        static::assertSame('foo', $info['data']['champs4']);
    }

    public function testPostFile()
    {
        $result = $this->getInternalAPI()->post(
            "/entite/1/connecteur/12/file/champs5",
            [
                'file_name' => 'test.txt',
                'file_content' => 'test...'
            ]
        );
        $this->assertEquals("test.txt", $result['data']['champs5'][0]);
        $this->expectOutputRegex("#test...#");
        $this->expectException("Exception");
        $this->expectExceptionMessage("Exit called with code 0");
        $this->getInternalAPI()->get("/entite/1/connecteur/12/file/champs5");
    }

    public function testAction(): void
    {
        $result = $this->getInternalAPI()->post('/entite/1/connecteur/12/action/ok');
        static::assertSame(['result' => true,'last_message' => 'OK !'], $result);
    }

    public function testActionFailed(): void
    {
        $result = $this->getInternalAPI()->post('/entite/1/connecteur/12/action/fail');
        self::assertSame(['result' => false, 'last_message' => 'Fail !'], $result);
    }

    public function testActionOnGlobalConnecteur(): void
    {
        $id_ce = $this->getInternalAPI()->post(
            '/entite/0/connecteur',
            ['libelle' => 'Horodateur', 'id_connecteur' => 'horodateur-interne']
        )['id_ce'];
        $result = $this->getInternalAPI()->post("/entite/0/connecteur/$id_ce/action/test-token");
        self::assertSame(['result', 'last_message'], array_keys($result));
    }

    public function testActionBadConnecteurID()
    {
        $internalAPI = $this->getInternalAPI();
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Ce connecteur n'existe pas.");
        $internalAPI->post("/entite/1/connecteur/foo/action/ok");
    }

    public function testActionForbiddenAction()
    {
        $internalAPI = $this->getInternalAPI();
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("L'action « not_possible »  n'est pas permise : internal-action n'est pas vérifiée");
        $internalAPI->post("/entite/1/connecteur/12/action/not_possible");
    }

    public function testActionBadActionName()
    {
        $internalAPI = $this->getInternalAPI();
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("L'action foo n'existe pas");
        $internalAPI->post("/entite/1/connecteur/12/action/foo");
    }

    /**
     * @throws Exception
     */
    public function testGetConnecteur(): void
    {
        $id_ce = $this->createConnector('iParapheur', 'Connecteur i-Parapheur')['id_ce'];
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->getConnecteurEntiteFormulaire($id_ce);

        $donneesFormulaire->setTabData([
            'iparapheur_wsdl' => 'https://iparapheur.test',
            'iparapheur_login' => 'admin@pastell',
            'iparapheur_password' => 'Xoo7kiey',
            'iparapheur_type' => 'PES',
            'not_existing_element' => "I don't exist",
        ]);
        $info = $this->getInternalAPI()->get("/entite/1/connecteur/$id_ce");
        static::assertSame([
            'iparapheur_nb_jour_max' => '30',
            'iparapheur_wsdl' => 'https://iparapheur.test',
            'iparapheur_login' => 'admin@pastell',
            'iparapheur_password' => 'MOT DE PASSE NON RECUPERABLE',
            'iparapheur_type' => 'PES',
            'not_existing_element' => "I don't exist",
        ], $info['data']);
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testGetContentWithoutRight(): void
    {
        $userCreationService = $this->getObjectInstancier()->getInstance(UserCreationService::class);
        $id_u = $userCreationService->create('badguy', 'test@bar.baz', 'user', 'user');

        $utilisateurRoleService = $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class);
        $utilisateurRoleService->addRole($id_u, 'admin', 2);

        $internalAPI = $this->getInternalAPI();
        $internalAPI->setUtilisateurId($id_u);

        try {
            $internalAPI->patch('/entite/2/connecteur/12/content', ['champs1' => 'bar']);
        } catch (Exception) {
            /* Nothing to do  */
        }

        $internalAPI->setUtilisateurId(1);
        $result = $internalAPI->get('/entite/1/connecteur/12/');

        static::assertSame([], $result['data']);
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testActionWithoutRight(): void
    {
        $userCreationService = $this->getObjectInstancier()->getInstance(UserCreationService::class);
        $id_u = $userCreationService->create('badguy', 'test@bar.baz', 'user', 'user');

        $utilisateurRoleService = $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class);
        $utilisateurRoleService->addRole($id_u, 'admin', 2);

        $internalAPI = $this->getInternalAPI();
        $internalAPI->setUtilisateurId($id_u);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Le connecteur 12 n'appartient pas à l'entité 2");
        $internalAPI->post('/entite/2/connecteur/12/action/ok');
    }

    public function testGetAll(): void
    {
        static::assertSame(
            [
                [
                    'id_ce' => '1',
                    'id_e' => '1',
                    'libelle' => 'Fake iParapheur',
                    'id_connecteur' => 'fakeIparapheur',
                    'type' => 'signature',
                    'frequence_en_minute' => '1',
                    'id_verrou' => '',
                    'global' => 0,
                    'denomination' => 'Bourg-en-Bresse',
                ],
                [
                    'id_ce' => '2',
                    'id_e' => '1',
                    'libelle' => 'Fake Tdt',
                    'id_connecteur' => 'fakeTdt',
                    'type' => 'TdT',
                    'frequence_en_minute' => '1',
                    'id_verrou' => '',
                    'global' => 0,
                    'denomination' => 'Bourg-en-Bresse',
                ],
                [
                    'id_ce' => '3',
                    'id_e' => '1',
                    'libelle' => 'SEDA Standard',
                    'id_connecteur' => 'actes-seda-standard',
                    'type' => 'Bordereau SEDA',
                    'frequence_en_minute' => '1',
                    'id_verrou' => '',
                    'global' => 0,
                    'denomination' => 'Bourg-en-Bresse',
                ],
                [
                    'id_ce' => '4',
                    'id_e' => '1',
                    'libelle' => 'Fake SAE',
                    'id_connecteur' => 'fakeSAE',
                    'type' => 'SAE',
                    'frequence_en_minute' => '1',
                    'id_verrou' => '',
                    'global' => 0,
                    'denomination' => 'Bourg-en-Bresse',
                ],
                [
                    'id_ce' => '5',
                    'id_e' => '1',
                    'libelle' => 'Fake GED',
                    'id_connecteur' => 'FakeGED',
                    'type' => 'GED',
                    'frequence_en_minute' => '1',
                    'id_verrou' => '',
                    'global' => 0,
                    'denomination' => 'Bourg-en-Bresse',
                ],
                [
                    'id_ce' => '6',
                    'id_e' => '1',
                    'libelle' => 'SEDA CG86',
                    'id_connecteur' => 'actes-seda-cg86',
                    'type' => 'Bordereau SEDA',
                    'frequence_en_minute' => '1',
                    'id_verrou' => '',
                    'global' => 0,
                    'denomination' => 'Bourg-en-Bresse',
                ],
                [
                    'id_ce' => '7',
                    'id_e' => '1',
                    'libelle' => 'SEDA locarchive',
                    'id_connecteur' => 'actes-seda-locarchive',
                    'type' => 'Bordereau SEDA',
                    'frequence_en_minute' => '1',
                    'id_verrou' => '',
                    'global' => 0,
                    'denomination' => 'Bourg-en-Bresse',
                ],
                [
                    'id_ce' => '8',
                    'id_e' => '1',
                    'libelle' => 'SEDA parametrable',
                    'id_connecteur' => 'actes-seda-parametrable',
                    'type' => 'Bordereau SEDA',
                    'frequence_en_minute' => '1',
                    'id_verrou' => '',
                    'global' => 0,
                    'denomination' => 'Bourg-en-Bresse',
                ],
                [
                    'id_ce' => '9',
                    'id_e' => '1',
                    'libelle' => 'mail-fournisseur-invitation',
                    'id_connecteur' => 'mail-fournisseur-invitation',
                    'type' => 'mail-fournisseur-invitation',
                    'frequence_en_minute' => '1',
                    'id_verrou' => '',
                    'global' => 0,
                    'denomination' => 'Bourg-en-Bresse',
                ],
                [
                    'id_ce' => '10',
                    'id_e' => '0',
                    'libelle' => 'Horodateur interne par défaut',
                    'id_connecteur' => 'horodateur-interne',
                    'type' => 'horodateur',
                    'frequence_en_minute' => '1',
                    'id_verrou' => '',
                    'global' => 1,
                    'denomination' => null,
                ],
                [
                    'id_ce' => '11',
                    'id_e' => '1',
                    'libelle' => 'Mail securise',
                    'id_connecteur' => 'mailsec',
                    'type' => 'mailsec',
                    'frequence_en_minute' => '1',
                    'id_verrou' => '',
                    'global' => 0,
                    'denomination' => 'Bourg-en-Bresse',
                ],
                [
                    'id_ce' => '12',
                    'id_e' => '1',
                    'libelle' => 'connecteur non associé',
                    'id_connecteur' => 'test',
                    'type' => 'test',
                    'frequence_en_minute' => '1',
                    'id_verrou' => '',
                    'global' => 0,
                    'denomination' => 'Bourg-en-Bresse',
                ],
                [
                    'id_ce' => '13',
                    'id_e' => '1',
                    'libelle' => 'Connecteur de test',
                    'id_connecteur' => 'test',
                    'type' => 'test',
                    'frequence_en_minute' => '1',
                    'id_verrou' => 'toto',
                    'global' => 0,
                    'denomination' => 'Bourg-en-Bresse',
                ],

            ],
            $this->getInternalAPI()->get('/connecteur/all')
        );
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testGetAllWithoutPermission(): void
    {
        $userCreationService = $this->getObjectInstancier()->getInstance(UserCreationService::class);
        $userId = $userCreationService->create('test', 'test@bar.baz', 'user', 'user');
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage("Acces interdit id_e=0, droit=connecteur:lecture,id_u=$userId");

        $this->getInternalAPIAsUser($userId)->get('/connecteur/all');
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testGetFileFromAnotherEntite(): void
    {
        $userCreationService = $this->getObjectInstancier()->getInstance(UserCreationService::class);
        $id_u = $userCreationService->create('badguy', 'test@bar.baz', 'user', 'user');

        $utilisateurRoleService = $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class);
        $utilisateurRoleService->addRole($id_u, 'admin', 2);

        $this->getInternalAPI()->post(
            '/entite/1/connecteur/12/file/champs5',
            [
                'file_name' => 'test.txt',
                'file_content' => 'test file content'
            ]
        );

        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Le connecteur 12 n'appartient pas à l'entité 2");

        $this->getInternalAPIAsUser($id_u)->get('/entite/2/connecteur/12/file/champs5');
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testGetFileReadOnly(): void
    {
        $this->getInternalAPI()->post(
            '/entite/1/connecteur/12/file/champs5',
            ['file_name' => 'test.txt', 'file_content' => 'test file content']
        );
        $userId = $this->createReadOnlyUser();

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage("Acces interdit id_e=1, droit=connecteur:edition,id_u=$userId");
        $this->getInternalAPIAsUser($userId)->get('/entite/1/connecteur/12/file/champs5');
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testGetExternalDataReadOnly(): void
    {
        $userId = $this->createReadOnlyUser();

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage("Acces interdit id_e=1, droit=connecteur:edition,id_u=$userId");
        $this->getInternalAPIAsUser($userId)->get('/entite/1/connecteur/12/externalData/external_data');
    }

    public static function writeWithoutLectureProvider(): iterable
    {
        yield 'file' => ['post', 'file/champs5', ['file_name' => 'a.txt', 'file_content' => 'x'], 'champs5', ['a.txt']];
        yield 'externalData' => ['patch', 'externalData/external_data', ['choix' => 'foo'], 'external_data', 'foo'];
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    #[DataProvider('writeWithoutLectureProvider')]
    public function testWriteWithoutLecture(
        string $method,
        string $resource,
        array $request,
        string $field_name,
        array|string $expected_value,
    ): void {
        $user_id = $this->createConnecteurUser(DroitType::EDITION);

        $connecteur_info = $this->getInternalAPIAsUser($user_id)
            ->$method("/entite/1/connecteur/12/$resource", $request);
        self::assertSame($expected_value, $connecteur_info['data'][$field_name]);
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    private function createReadOnlyUser(): int
    {
        return $this->createConnecteurUser(DroitType::LECTURE);
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    private function createConnecteurUser(DroitType $droitType): int
    {
        $role = 'connecteur-user';
        $roleSql = $this->getObjectInstancier()->getInstance(RoleSQL::class);
        $roleService = $this->getObjectInstancier()->getInstance(RoleService::class);
        $roleSql->insert($role, $role);
        $roleService->addDroit($role, DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE));
        $roleService->addDroit($role, DroitService::getDroitFor(DroitService::DROIT_CONNECTEUR, $droitType));
        $userCreationService = $this->getObjectInstancier()->getInstance(UserCreationService::class);
        $user_id = $userCreationService->create($role, 'connecteur-user@example.invalid', 'user', 'user');
        $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)
            ->addRole($user_id, $role, self::ID_E_COL);
        return $user_id;
    }

    public function testGetMissingFile(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("Ce fichier n'existe pas");
        $this->getInternalAPI()->get('/entite/1/connecteur/12/file/champs5');
    }

    public function testGetExternalData(): void
    {
        static::assertSame(
            ['pierre', 'feuille', 'ciseaux', 'lézard', 'Spock'],
            $this->getInternalAPI()->get('/entite/1/connecteur/12/externalData/external_data')
        );
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testGetExternalDataFromAnotherEntite(): void
    {
        $userCreationService = $this->getObjectInstancier()->getInstance(UserCreationService::class);
        $id_u = $userCreationService->create('badguy', 'test@bar.baz', 'user', 'user');
        $utilisateurRoleService = $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class);
        $utilisateurRoleService->addRole($id_u, 'admin', 2);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Le connecteur 12 n'appartient pas à l'entité 2");
        $this->getInternalAPI()->get('/entite/2/connecteur/12/externalData/external_data');
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testPostWithReadPermission(): void
    {
        $roleSql = $this->getObjectInstancier()->getInstance(RoleSQL::class);
        $roleService = $this->getObjectInstancier()->getInstance(RoleService::class);
        $roleSql->insert('readonly', 'readonly');
        $roleService->addDroit('readonly', DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE));
        $userCreationService = $this->getObjectInstancier()->getInstance(UserCreationService::class);
        $userId = $userCreationService->create('readonly', 'readonly@example.org', 'user', 'user');
        $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)->addRole($userId, 'readonly', self::ID_E_COL);

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Acces interdit id_e=1, droit=connecteur:edition,id_u=3');

        $this->getInternalAPIAsUser($userId)->post('/entite/1/connecteur', [
            'libelle' => 'Connecteur de test',
            'id_connecteur' => 'test'
        ]);
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testPostFileWithReadPermission(): void
    {
        $roleSql = $this->getObjectInstancier()->getInstance(RoleSQL::class);
        $roleService = $this->getObjectInstancier()->getInstance(RoleService::class);
        $roleSql->insert('readonly', 'readonly');
        $roleService->addDroit('readonly', DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE));
        $userCreationService = $this->getObjectInstancier()->getInstance(UserCreationService::class);
        $userId = $userCreationService->create('readonly', 'readonly@example.org', 'user', 'user');
        $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)->addRole($userId, 'readonly', self::ID_E_COL);

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Acces interdit id_e=1, droit=connecteur:edition,id_u=3');

        $this->getInternalAPIAsUser($userId)->post('/entite/1/connecteur/12/file/champs5', [
            'file_name' => 'test.txt',
            'file_content' => 'test file content'
        ]);
    }

    public function testDeleteFile(): void
    {
        $this->getInternalAPI()->post('/entite/1/connecteur/12/file/champs5', [
            'file_name' => 'test.txt',
            'file_content' => 'test file content'
        ]);
        $result = $this->getInternalAPI()->delete('/entite/1/connecteur/12/file/champs5');
        static::assertEquals('ok', $result['result']);
    }

    public function testDeleteMultipleFile(): void
    {
        $this->getInternalAPI()->post('/entite/1/connecteur', [
            'libelle' => 'Connecteur de test',
            'id_connecteur' => 'mailsec'
        ]);
        $this->getInternalAPI()->post('/entite/1/connecteur/14/file/embeded_image/0', [
            'file_name' => 'img_test_1',
            'file_content' => 'ExifMM*0100'
        ]);
        $this->getInternalAPI()->post('/entite/1/connecteur/14/file/embeded_image/1', [
            'file_name' => 'img_test_2',
            'file_content' => 'ExifMM*0100'
        ]);
        $result = $this->getInternalAPI()->delete('/entite/1/connecteur/14/file/embeded_image/1');
        static::assertEquals('ok', $result['result']);
        $result = $this->getInternalAPI()->delete('/entite/1/connecteur/14/file/embeded_image');
        static::assertEquals('ok', $result['result']);
    }

    public function testDeleteMissingFile(): void
    {
        $result = $this->getInternalAPI()->delete('/entite/1/connecteur/12/file/champs5');
        static::assertSame('ok', $result['result']);
    }

    public function testDeleteMissingParameter(): void
    {
        $this->expectException(Exception::class);
        $this->getInternalAPI()->delete('/entite/1/connecteur/12/file/');
        $this->expectExceptionMessage('Paramètre manquant');
    }

    public static function invalidFileNumberProvider(): iterable
    {
        yield 'get' => ['get', NotFoundException::class];
        yield 'post' => ['post', BadRequestException::class];
        yield 'delete' => ['delete', BadRequestException::class];
    }

    #[DataProvider('invalidFileNumberProvider')]
    public function testInvalidFileNumber(string $method, string $exception_class): void
    {
        $this->getInternalAPI()->post('/entite/1/connecteur/12/file/champs5', [
            'file_name' => 'test.txt',
            'file_content' => 'test file content',
        ]);
        try {
            $this->getInternalAPI()->$method('/entite/1/connecteur/12/file/champs5/abc', [
                'file_name' => 'other.txt',
                'file_content' => 'other content',
            ]);
            self::fail('The file number must be refused');
        } catch (NotFoundException | BadRequestException $e) {
            self::assertInstanceOf($exception_class, $e);
        }
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->getConnecteurEntiteFormulaire(12);
        self::assertSame('test file content', $donneesFormulaire->getFileContent('champs5'));
        self::assertSame('test.txt', $donneesFormulaire->getFileName('champs5'));
    }

    public static function invalidIdProvider(): iterable
    {
        yield 'connecteur' => ['/entite/1/connecteur/12abc', UnrecoverableException::class];
        yield 'entity' => ['/entite/1abc/connecteur/12', NotFoundException::class];
    }

    #[DataProvider('invalidIdProvider')]
    public function testDeleteInvalidId(string $resource, string $exception_class): void
    {
        try {
            $this->getInternalAPI()->delete($resource);
            self::fail('The identifier must be refused');
        } catch (NotFoundException | UnrecoverableException $e) {
            self::assertInstanceOf($exception_class, $e);
        }
        self::assertSame('12', $this->getInternalAPI()->get('/entite/1/connecteur/12')['id_ce']);
    }

    public static function invalidParameterProvider(): iterable
    {
        $connecteur = '/entite/1/connecteur/12';
        yield 'file_content' => ['post', "$connecteur/file/champs5", ['file_content' => ['x']]];
        yield 'action_params' => ['post', "$connecteur/action/ok", ['action_params' => 'x']];
        yield 'libelle' => ['patch', $connecteur, ['libelle' => ['x']]];
        yield 'id_verrou' => ['patch', $connecteur, ['libelle' => 'x', 'id_verrou' => ['x']]];
        yield 'frequence text' => ['patch', $connecteur, ['libelle' => 'x', 'frequence_en_minute' => 'abc']];
        yield 'frequence suffix' => ['patch', $connecteur, ['libelle' => 'x', 'frequence_en_minute' => '12abc']];
        yield 'frequence array' => ['patch', $connecteur, ['libelle' => 'x', 'frequence_en_minute' => ['5']]];
        yield 'create libelle' => ['post', '/entite/1/connecteur', ['libelle' => ['x'], 'id_connecteur' => 'test']];
        yield 'create id' => ['post', '/entite/1/connecteur', ['libelle' => 'x', 'id_connecteur' => ['test']]];
    }

    #[DataProvider('invalidParameterProvider')]
    public function testInvalidParameter(string $method, string $resource, array $request): void
    {
        $connecteur_list = $this->getInternalAPI()->get('/entite/1/connecteur');
        try {
            $this->getInternalAPI()->$method($resource, $request);
            self::fail('The parameter must be refused');
        } catch (BadRequestException $e) {
            self::assertStringStartsWith('Le paramètre ', $e->getMessage());
        }
        self::assertSame($connecteur_list, $this->getInternalAPI()->get('/entite/1/connecteur'));
    }

    public function testDeleteFileWithoutPerm(): void
    {
        $this->getInternalAPI()->post('/entite/1/connecteur/12/file/champs5', [
            'file_name' => 'test.txt',
            'file_content' => 'test file content'
        ]);

        $result = $this->getInternalAPI()->delete('/entite/1/connecteur/12/file/champs5');
        static::assertEquals('ok', $result['result']);

        $roleSql = $this->getObjectInstancier()->getInstance(RoleSQL::class);
        $roleService = $this->getObjectInstancier()->getInstance(RoleService::class);
        $roleSql->insert('readonly', 'readonly');
        $roleService->addDroit('readonly', DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE));
        $userCreationService = $this->getObjectInstancier()->getInstance(UserCreationService::class);
        $userId = $userCreationService->create('readonly', 'readonly@example.org', 'user', 'user');
        $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)->addRole($userId, 'readonly', self::ID_E_COL);

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Acces interdit id_e=1, droit=connecteur:edition,id_u=3');
        $this->getInternalAPIAsUser($userId)->delete('/entite/1/connecteur/12/file/champs5');
    }

    public function testCreateOnEntiteRacineWithAllowedConnecteur(): void
    {
        $info = $this->getInternalAPI()->post(
            '/entite/0/connecteur',
            ['libelle' => 'test', 'id_connecteur' => 'transformation-generique', 'global' => 0]
        );

        static::assertSame('0', $info['id_e']);
        static::assertSame('test', $info['libelle']);
        static::assertSame('transformation-generique', $info['id_connecteur']);
        static::assertSame(0, $info['global']);
    }

    public function testCreateOnEntiteRacineWithNotAllowedConnecteur(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Le connecteur « glaneur-sftp » ne peut pas être ajouté sur l'entité racine.");

        $this->getInternalAPI()->post(
            '/entite/0/connecteur',
            ['libelle' => 'test', 'id_connecteur' => 'glaneur-sftp', 'global' => 0]
        );
    }

    public function testPostFileKeepsBaseNameOfFileNameWithPath(): void
    {
        $this->getInternalAPI()->post(
            '/entite/1/connecteur/12/file/champs5',
            ['file_name' => '../../data/config/zz.php', 'file_content' => 'test...']
        );
        self::assertSame('zz.php', $this->getConnecteurFactory()->getConnecteurConfig(12)->getFileName('champs5'));
    }

    public function testPostChunkRejectsInvalidFileName(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessage('doit être un nom de fichier');
        $this->getInternalAPI()->post(
            '/entite/1/connecteur/12/chunk/champs5/0',
            ['file_name' => '../../data/config/..']
        );
    }

    public function testPostInvalidChunk(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_REQUEST['file_name'] = 'toto.txt';
        $_REQUEST['chunk_number'] = 1;
        $_REQUEST['total_chunks'] = 1;
        $_REQUEST['total_size'] = 1;
        $_FILES['file'] = [
            'name' => 'chunk1',
            'type' => 'text/plain',
            'error' => UPLOAD_ERR_PARTIAL,
            'size' => 1,
            'tmp_name' => '/nonexistent',
        ];

        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessage('Morceau de fichier invalide');
        try {
            $this->getInternalAPI()->post('/entite/1/connecteur/12/chunk/champs5/0', ['file_name' => 'toto.txt']);
        } finally {
            unset($_FILES['file']);
        }
    }

    public function testPostChunk(): void
    {
        $this->createChunk();
        try {
            $response = $this->getInternalAPI()->post(
                '/entite/1/connecteur/12/chunk/champs5/0',
                ['file_name' => 'toto.txt']
            );
        } finally {
            unset($_FILES['file']);
        }

        $this->expectOutputRegex('/HTTP\/1.1 201 Created/');
        self::assertSame('File uploaded', $response['message']);
        self::assertSame([], $response['onchange_error_list']);
        self::assertSame('1', $this->getConnecteurFactory()->getConnecteurConfig(12)->getFileContent('champs5'));
        $connecteur_action = $this->getObjectInstancier()->getInstance(ConnecteurActionService::class)
            ->getByIdCe(12)[0];
        self::assertSame(self::ID_E_COL, (int) $connecteur_action['id_e']);
        self::assertSame(self::ID_U_ADMIN, (int) $connecteur_action['id_u']);
    }

    public function testPostChunkWithoutField(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessage('Les paramètres field_name et file_name sont obligatoires');
        $this->getInternalAPI()->post('/entite/1/connecteur/12/chunk', ['file_name' => 'toto.txt']);
    }

    public function testPostChunkNotFile(): void
    {
        $this->createChunk();
        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessage("Le champ `champs1` n'est pas un champ fichier");
        try {
            $this->getInternalAPI()->post('/entite/1/connecteur/12/chunk/champs1/0', ['file_name' => 'toto.txt']);
        } finally {
            unset($_FILES['file']);
        }
    }

    private function createChunk(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_REQUEST['file_name'] = 'toto.txt';
        $_REQUEST['chunk_number'] = 1;
        $_REQUEST['total_chunks'] = 1;
        $_REQUEST['total_size'] = 1;
        $tmp_file_path = (new TmpFile())->copyToTmpDir(__DIR__ . '/fixtures/chunk1', 'chunk1');
        $_FILES['file'] = [
            'name' => 'chunk1',
            'type' => 'text/plain',
            'error' => UPLOAD_ERR_OK,
            'size' => 1,
            'tmp_name' => $tmp_file_path,
        ];
        // The chunk is not an uploaded file: it is put in the chunk directory as Flow would do
        $chunk_name = call_user_func((new Config())->getHashNameCallback(), (new ChunkRequest())->getRequest());
        copy(
            $tmp_file_path,
            $this->getObjectInstancier()->getInstance('upload_chunk_directory') . '/' . $chunk_name . '_1'
        );
    }
}
