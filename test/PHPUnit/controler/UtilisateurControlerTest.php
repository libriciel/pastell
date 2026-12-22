<?php

use Pastell\Service\Utilisateur\UserCreationService;
use Pastell\Service\Utilisateur\UserEmailChangeService;
use Pastell\Service\Utilisateur\UserPasswordService;
use Pastell\Service\Utilisateur\UtilisateurRoleService;
use Pastell\Service\Utilisateur\UserTokenService;
use Pastell\Service\Entite\EntityCreationService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Utilisateur\RoleService;

class UtilisateurControlerTest extends ControlerTestCase
{
    private function getUtilisateurControler(): UtilisateurControler
    {
        return $this->getControlerInstance(UtilisateurControler::class);
    }

    /**
     * @throws LastErrorException
     */
    public function testDoEditionAction(): void
    {
        $password = 'D@iw3DDf41Nl$DXzMJL!Uc2Yo';
        $this->setPostInfo([
            'login' => 'foo',
            'password' => $password,
            'password2' => $password,
            'nom' => 'baz',
            'prenom' => 'buz',
            'email' => 'boz@example.invalid',
        ]);

        try {
            $this->getUtilisateurControler()->doEditionAction();
        } catch (LastMessageException) {
            /** Nothing to do */
        }

        $utilisateurSQL = $this->getObjectInstancier()->getInstance(UtilisateurSQL::class);
        static::assertEquals('boz@example.invalid', $utilisateurSQL->getInfo(3)['email']);
        // Password cannot be set with web controller
        static::assertFalse(
            $this->getObjectInstancier()->getInstance(UserPasswordService::class)->verifyPassword(3, $password)
        );
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function testModifPasswordAction()
    {
        $this->getObjectInstancier()->setInstance('password_min_entropy', 0);
        $this->getUtilisateurControler()->_beforeAction();
        $this->getUtilisateurControler()->modifPasswordAction();
        $this->expectOutputRegex('#<h1>Modification de votre mot de passe</h1#');
    }

    public function testsuppressionAction(): void
    {
        $this->setGetInfo(['id_u' => 2]);
        $this->getUtilisateurControler()->suppressionAction();
        $this->expectOutputRegex("#<title>Suppression de l(.*)utilisateur Eric Pommateau - Pastell</title>#");
    }

    public function testDoSuppressionAction(): void
    {
        $utilisateurSQL = $this->getObjectInstancier()->getInstance(UtilisateurSQL::class);
        self::assertTrue($utilisateurSQL->exists(2));
        $this->setPostInfo(['id_u' => 2]);
        try {
            $this->getUtilisateurControler()->doSuppressionAction();
        } catch (Exception $e) {
            echo $e->getMessage();
        }
        self::assertFalse($utilisateurSQL->exists(2));
        $this->expectOutputRegex("#L'utilisateur 2 a été supprimé#");
    }

    public function testDoSuppressionActionWhenSuicide(): void
    {
        $utilisateurSQL = $this->getObjectInstancier()->getInstance(UtilisateurSQL::class);
        self::assertTrue($utilisateurSQL->exists(2));
        $this->setPostInfo(['id_u' => 1]);
        try {
            $this->getUtilisateurControler()->doSuppressionAction();
        } catch (Exception $e) {
            self::assertStringContainsString(
                "Impossible de vous supprimer vous-même",
                $e->getMessage()
            );
        }
        self::assertTrue($utilisateurSQL->exists(2));
    }

    public function testDisable(): void
    {
        $utilisateurSQL = $this->getObjectInstancier()->getInstance(UtilisateurSQL::class);
        self::assertTrue($utilisateurSQL->isEnabled(2));
        $this->setPostInfo(['id_u' => 2]);
        try {
            $this->getUtilisateurControler()->disableAction();
        } catch (Exception $e) {
            /* Nothing to do*/
        }
        self::assertFalse($utilisateurSQL->isEnabled(2));
        self::assertMatchesRegularExpression(
            "#L'utilisateur eric a été désactivé#",
            $this->getLogRecords()[0]['message']
        );
    }

    public function testEnable(): void
    {
        $utilisateurSQL = $this->getObjectInstancier()->getInstance(UtilisateurSQL::class);
        $utilisateurSQL->disable(2);
        self::assertFalse($utilisateurSQL->isEnabled(2));
        $this->setPostInfo(['id_u' => 2]);
        try {
            $this->getUtilisateurControler()->enableAction();
        } catch (Exception $e) {
            /* Nothing to do*/
        }
        self::assertTrue($utilisateurSQL->isEnabled(2));
        self::assertMatchesRegularExpression(
            "#L'utilisateur eric a été activé#",
            $this->getLogRecords()[0]['message']
        );
    }

    public function testCantDisableMyself(): void
    {
        $utilisateurSQL = $this->getObjectInstancier()->getInstance(UtilisateurSQL::class);
        self::assertTrue($utilisateurSQL->isEnabled(1));
        $this->setPostInfo(['id_u' => 1]);
        try {
            $this->getUtilisateurControler()->disableAction();
        } catch (Exception $e) {
            self::assertMatchesRegularExpression('#Impossible de vous désactiver vous-même#', $e->getMessage());
            /* Nothing to do*/
        }
        self::assertTrue($utilisateurSQL->isEnabled(1));
    }

    public function testAddToken(): void
    {
        $this->setPostInfo([
            'name' => 'token',
        ]);
        try {
            $this->getUtilisateurControler()->doAddTokenAction();
        } catch (Exception $e) {
            static::assertMatchesRegularExpression(
                '/La valeur de votre jeton est <strong>(.*)<\/strong>/',
                $e->getMessage()
            );
        }
    }

    public function testAddTokenWithoutName(): void
    {
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage('Le nom du token est obligatoire');
        $this->getUtilisateurControler()->doAddTokenAction();
    }

    public function testAddTokenWithPastDate(): void
    {
        $this->setPostInfo(['name' => 'token', 'expiration' => '2022-04-23']);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("La date d'expiration est antérieure à la date d'aujourd'hui");
        $this->getUtilisateurControler()->doAddTokenAction();
    }

    public function testDeleteToken(): void
    {
        $userTokenService = $this->getObjectInstancier()->getInstance(UserTokenService::class);
        $token = $userTokenService->createToken(self::ID_U_ADMIN, 'token');
        $this->setPostInfo(['id' => 1]);
        try {
            $this->getUtilisateurControler()->deleteTokenAction();
        } catch (Exception $e) {
            self::assertMatchesRegularExpression(
                "/Le jeton a été supprimé/",
                $e->getMessage()
            );
        }
        static::assertNull($userTokenService->getUserFromToken($token));
    }

    public function testRenewToken(): void
    {
        $userTokenService = $this->getObjectInstancier()->getInstance(UserTokenService::class);
        $tokenBefore = $userTokenService->createToken(self::ID_U_ADMIN, 'token');
        $this->setPostInfo(['id' => 1]);
        try {
            $this->getUtilisateurControler()->renewTokenAction();
        } catch (Exception $e) {
            self::assertMatchesRegularExpression(
                "/Le jeton a été renouvelé/",
                $e->getMessage()
            );
        }
        $allTokens = $userTokenService->getTokens(self::ID_U_ADMIN);
        self::assertCount(1, $allTokens);
        self::assertNotContains($tokenBefore, $allTokens);
        self::assertEquals('token', $allTokens[0]['name']);
    }

    private int $api_user_id;
    private int $admin_inf;
    private UserTokenService $userTokenService;

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    private function setUpRemoteToken(): void
    {
        $entiteCreationService = $this->getObjectInstancier()->getInstance(EntityCreationService::class);
        $id_e1 = $entiteCreationService->create('entite1', '000000000');
        $id_e2 = $entiteCreationService->create('entite2', '000000000');
        $userCreationService = $this->getObjectInstancier()->getInstance(UserCreationService::class);
        $this->api_user_id = $userCreationService->createAPI('api_user', $id_e1, 'api', 'user');
        $this->admin_inf = $userCreationService->create('admin_inferieur', 'admin@example.invalid', 'admin', 'admin', $id_e2);
        $utilisateurRoleService = $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class);
        $utilisateurRoleService->addRole($this->admin_inf, 'admin', $id_e2);
        $this->userTokenService = $this->getObjectInstancier()->getInstance(UserTokenService::class);
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testRemoteAddTokenNoRights(): void
    {
        $this->setUpRemoteToken();
        $userController = $this->getUtilisateurControler();
        $userController->getAuthentification()->connexion('admin_inferieur', $this->admin_inf);
        $this->setGetInfo(['id_u' => $this->api_user_id]);
        try {
            $userController->doAddTokenAction();
        } catch (Exception $e) {
            self::assertMatchesRegularExpression(
                "/Vous n'avez pas les droits nécessaires pour éxecuter cette action/",
                $e->getMessage()
            );
        }
        static::assertCount(0, $this->userTokenService->getTokens($this->api_user_id));
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testRemoteAddToken(): void
    {
        $this->setUpRemoteToken();
        $this->setGetInfo(['id_u' => $this->api_user_id]);
        $this->setPostInfo(['name' => 'token']);
        try {
            $this->getUtilisateurControler()->doAddTokenAction();
        } catch (Exception $e) {
            self::assertMatchesRegularExpression(
                '/La valeur de votre jeton est/',
                $e->getMessage()
            );
        }
        static::assertCount(1, $this->userTokenService->getTokens($this->api_user_id));
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testRemoteRenewTokenNoRights(): void
    {
        $this->setUpRemoteToken();
        $this->userTokenService->createToken($this->api_user_id, 'token');
        $userController = $this->getUtilisateurControler();
        $userController->getAuthentification()->connexion('admin_inferieur', $this->admin_inf);
        $this->setPostInfo(['id' => 1]);
        try {
            $userController->renewTokenAction();
        } catch (Exception $e) {
            self::assertMatchesRegularExpression(
                "/Vous n'avez pas les droits nécessaires pour éxecuter cette action/",
                $e->getMessage()
            );
        }
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testRemoteRenewToken(): void
    {
        $this->setUpRemoteToken();
        $this->userTokenService->createToken($this->api_user_id, 'token');
        $this->setPostInfo(['id' => 1]);
        try {
            $this->getUtilisateurControler()->renewTokenAction();
        } catch (Exception $e) {
            self::assertMatchesRegularExpression(
                '/Le jeton a été renouvelé/',
                $e->getMessage()
            );
        }
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testRemoteDeleteTokenNoRights(): void
    {
        $this->setUpRemoteToken();
        $this->userTokenService->createToken($this->api_user_id, 'token');
        $userController = $this->getUtilisateurControler();
        $userController->getAuthentification()->connexion('admin_inferieur', $this->admin_inf);
        $this->setPostInfo(['id' => 1]);
        try {
            $userController->deleteTokenAction();
        } catch (Exception $e) {
            self::assertMatchesRegularExpression(
                "/Vous n'avez pas les droits nécessaires pour éxecuter cette action/",
                $e->getMessage()
            );
        }
        static::assertCount(1, $this->userTokenService->getTokens($this->api_user_id));
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testRemoteDeleteToken(): void
    {
        $this->setUpRemoteToken();
        $token = $this->userTokenService->createToken($this->api_user_id, 'token');
        $this->setPostInfo(['id' => 1]);
        try {
            $this->getUtilisateurControler()->deleteTokenAction();
        } catch (Exception $e) {
            self::assertMatchesRegularExpression(
                '/Le jeton a été supprimé/',
                $e->getMessage()
            );
        }
        static::assertNull($this->userTokenService->getUserFromToken($token));
    }

    public function testDeleteRole(): void
    {
        $this->setPostInfo([
            'id_u' => 2,
            'role' => 'aucun droit',
            'id_e' => 1,
        ]);
        try {
            $this->getUtilisateurControler()->supprimeRoleAction();
        } catch (LastMessageException $e) {
            self::assertMatchesRegularExpression(
                '/Le rôle <i>aucun droit<\/i> a été retiré/',
                $e->getMessage()
            );
        }
    }

    public function testDeleteRoleUnknownRole(): void
    {
        $this->setPostInfo([
            'id_u' => 2,
            'role' => 'foo',
            'id_e' => 1,
        ]);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("Le role spécifié n'existe pas {role=foo}");
        $this->getUtilisateurControler()->supprimeRoleAction();
    }

    public function testDeleteRoleEmpty(): void
    {
        $this->setPostInfo([
            'id_u' => 2,
            'role' => '',
            'id_e' => 1,
        ]);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage('Veuillez sélectionner un rôle');
        $this->getUtilisateurControler()->supprimeRoleAction();
    }

    public function testAddRole(): void
    {
        $this->setPostInfo([
            'id_u' => 2,
            'role' => 'autre',
            'id_e' => 1,
        ]);
        try {
            $this->getUtilisateurControler()->ajoutRoleAction();
        } catch (LastMessageException $e) {
            self::assertStringContainsString("a été attribué à l'utilisateur", $e->getMessage());
        }
        self::assertTrue(
            $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)->hasRole(2, 'autre', 1)
        );
    }

    public function testAddRoleEmpty(): void
    {
        $this->setPostInfo([
            'id_u' => 2,
            'role' => '',
            'id_e' => 1,
        ]);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage('Veuillez sélectionner un rôle');
        $this->getUtilisateurControler()->ajoutRoleAction();
    }

    public function testAddRoleAlreadyGranted(): void
    {
        $this->setPostInfo([
            'id_u' => 2,
            'role' => 'admin',
            'id_e' => 1,
        ]);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("Ce droit a déjà été attribué à l'utilisateur");
        $this->getUtilisateurControler()->ajoutRoleAction();
    }

    public function testAddRoleUnknownUser(): void
    {
        $this->setPostInfo([
            'id_u' => 42,
            'role' => 'admin',
            'id_e' => 1,
        ]);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("L'utilisateur n'existe pas : {id_u=42}");
        $this->getUtilisateurControler()->ajoutRoleAction();
    }

    public function testAddRoleWithoutDroit(): void
    {
        $this->setPostInfo([
            'id_u' => 2,
            'role' => 'admin',
            'id_e' => 1,
        ]);
        $controller = $this->getUtilisateurControler();
        $this->authenticateNewUserWithPermission([
            DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::EDITION),
        ]);

        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage('(1:utilisateur:edition)');
        $controller->ajoutRoleAction();
    }

    public function testAddRoleNotDelegable(): void
    {
        $this->setPostInfo([
            'id_u' => 2,
            'role' => 'admin',
            'id_e' => 1,
        ]);
        $controller = $this->getUtilisateurControler();
        $this->authenticateNewUserWithPermission([
            DroitService::getDroitFor(DroitService::DROIT_UTILISATEUR, DroitType::EDITION),
        ]);

        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage('Vous ne pouvez pas attribuer le rôle admin');
        $controller->ajoutRoleAction();
    }

    public function testDetailRoleEntityTree(): void
    {
        $controller = $this->getUtilisateurControler();
        $id_u = $this->authenticateNewUserWithPermission([
            DroitService::getDroitFor(DroitService::DROIT_UTILISATEUR, DroitType::LECTURE),
            DroitService::getDroitFor(DroitService::DROIT_UTILISATEUR, DroitType::EDITION),
        ]);

        $this->displayDetail($controller, $id_u);

        self::assertSame([1, 2], $this->getTreeEntityIds($controller->getViewParameterByKey('tree')));
    }

    public function testDetailRoleTreeWithoutDroit(): void
    {
        $controller = $this->getUtilisateurControler();
        $id_u = $this->authenticateNewUserWithPermission([
            DroitService::getDroitFor(DroitService::DROIT_UTILISATEUR, DroitType::LECTURE),
            DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::EDITION),
        ]);

        $this->displayDetail($controller, $id_u);

        self::assertSame([], $this->getTreeEntityIds($controller->getViewParameterByKey('tree')));
        self::assertSame([1, 2], array_column($controller->getViewParameterByKey('arbre'), 'id_e'));
    }

    private function displayDetail(UtilisateurControler $controller, int $id_u): void
    {
        $controller->setGetInfo(new Recuperateur(['id_u' => $id_u]));
        \ob_start();
        $controller->detailAction();
        \ob_get_clean();
    }

    private function getTreeEntityIds(string $tree): array
    {
        $entity_id_list = [];
        $node_list = \json_decode($tree, true, flags: \JSON_THROW_ON_ERROR);
        while ($node_list) {
            $node = array_shift($node_list);
            $entity_id_list[] = (int)$node['value'];
            array_push($node_list, ...($node['children'] ?? []));
        }
        sort($entity_id_list);
        return $entity_id_list;
    }

    /**
     * @throws UnrecoverableException
     * @throws NotFoundException
     * @throws ConflictException
     * @throws LastMessageException
     */
    public function testAccesPageCreationFail(): void
    {
        $this->setGetInfo([
            'id_e' => 1,
        ]);
        $controller = $this->getUtilisateurControler();
        $user = $this->getObjectInstancier()->getInstance(UserCreationService::class)
            ->create('tester', 'tester@example.invalid', 'tester', 'tester');
        $this->getObjectInstancier()->getInstance(RoleSQL::class)
            ->insert('entiteLectureEdition', 'Droit utilisateur');
        $this->getObjectInstancier()->getInstance(RoleService::class)
            ->addDroit('entiteLectureEdition', DroitService::getDroitFor(DroitService::DROIT_UTILISATEUR, DroitType::EDITION));
        $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)
            ->addRole(3, 'entiteLectureEdition', 1);

        $this->getObjectInstancier()->getInstance(Authentification::class)->connexion('tester', 3);

        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("Vous n'avez pas les droits nécessaires (1:utilisateur:creation) pour accéder à cette page");
        $controller->editionAction();
    }

    /**
     * @throws UnrecoverableException
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function testAccesPageCreation(): void
    {
        \ob_start();
        $this->getUtilisateurControler()->editionAction();
        \ob_get_clean();
        $pageTitle = $this->getUtilisateurControler()->getViewParameterByKey('page_title');
        static::assertSame($pageTitle, 'Nouvel utilisateur ');
    }

    /**
     * @throws ConflictException
     * @throws LastMessageException
     * @throws UnrecoverableException
     */
    public function testDoEditionCreationWithoutRight(): void
    {
        $controller = $this->getUtilisateurControler();
        $this->authenticateNewUserWithPermission(
            [DroitService::getDroitFor(DroitService::DROIT_UTILISATEUR, DroitType::EDITION)]
        );
        $this->setPostInfo([
            'id_e' => 1,
            'login' => 'foo',
            'nom' => 'baz',
            'prenom' => 'buz',
            'email' => 'foo@example.invalid',
        ]);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("Vous n'avez pas les droits nécessaires (1:utilisateur:creation)");
        $controller->doEditionAction();
    }

    public function testDoEditionActionNoPassword()
    {
        $this->setPostInfo([
            'login' => 'foo',
            'password' => 'D@iw3DDf41Nl$DXzMJL!Uc2Yo',
            'nom' => 'baz',
            'prenom' => 'buz',
            'email' => 'boz@example.invalid'
        ]);
        try {
            $this->getUtilisateurControler()->doEditionAction();
        } catch (LastMessageException $e) {
            /** Nothing to do */
        }
        $utilisateurSQL = $this->getObjectInstancier()->getInstance(UtilisateurSQL::class);
        $userCreated = $utilisateurSQL->getInfo(3);

        $this->setPostInfo([
            'id_u' => 3,
            'login' => 'foo',
            'nom' => 'baz',
            'prenom' => 'buz',
            'email' => 'boz@example.invalid'
        ]);
        try {
            $this->getUtilisateurControler()->doEditionAction();
        } catch (LastMessageException $e) {
            /** Nothing to do */
        }
        $userUpdated = $utilisateurSQL->getInfo(3);
        self::assertSame($userCreated['password'], $userUpdated['password']);
    }

    /**
     * @throws UnrecoverableException
     * @throws LastErrorException
     * @throws ConflictException|LastMessageException
     */
    public function testNotificationAjoutActionBySelf(): void
    {
        $utilisateurControler = $this->getUtilisateurControler();
        $id_u = $this->authenticateNewUserWithPermission(
            [
                DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE),
                DroitService::getDroitFor('actes-generique', DroitType::EDITION),
                DroitService::getDroitFor('actes-generique', DroitType::LECTURE),
            ],
            1
        );

        $this->setPostInfo([
            'id_u' => $id_u,
            'id_e' => 1,
            'type' => 'actes-generique',
            'source' => 'moi',
        ]);
        try {
            $utilisateurControler->notificationAjoutAction();
        } catch (LastMessageException $e) {
            static::assertSame(3, $id_u);
            static::assertStringContainsString(
                'Utilisateur/notification?id_u=3&id_e=1&type=actes-generique&source=moi',
                $e->getMessage()
            );
        }

        $this->setGetInfo(['id_u' => $id_u, 'source' => 'moi']);
        $utilisateurControler->_beforeAction();
    }

    /**
     * @throws LastMessageException
     */
    public function testNotificationAjoutActionByOther(): void
    {
        $this->setPostInfo([
            'id_u' => 2,
            'id_e' => 1,
            'type' => 'actes-generique',
        ]);

        $this->expectException(LastErrorException::class);
        $this->getUtilisateurControler()->notificationAjoutAction();
        static::assertLastMessage('Vous ne pouvez pas ajouter de notifications à un autre utilisateur',);
    }

    public function testNotificationAjoutActionWithoutType(): void
    {
        $this->setPostInfo([
            'id_u' => 1,
            'id_e' => 1,
            'type' => '',
        ]);
        try {
            $this->getUtilisateurControler()->notificationAjoutAction();
        } catch (LastErrorException $e) {
            static::assertStringContainsString("Vous n'avez sélectionné aucun type de dossier", $e->getMessage());
        }
    }

    /**
     * @throws LastErrorException
     */
    public function testNotificationSuppressionActionBySelf(): void
    {
        $utilisateurControler = $this->getUtilisateurControler();
        $utilisateurControler->getNotificationService()->subscribe(
            1,
            1,
            'actes-generique',
            NotificationSubscription::ALL_ACTION,
            false
        );

        $this->setPostInfo([
            'id_u' => 1,
            'id_n' => 1,
            'id_e' => 1,
            'type' => 'actes-generique',
        ]);

        try {
            $this->getUtilisateurControler()->notificationSuppressionAction();
        } catch (LastMessageException $e) {
            static::assertStringContainsString(
                'La notification a été supprimée',
                $e->getMessage()
            );
        }
    }

    /**
     * @throws UnrecoverableException
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function testNotificationModifBySelf(): void
    {
        $utilisateurControler = $this->getUtilisateurControler();
        $utilisateurControler->getNotificationService()->subscribe(
            1,
            1,
            'actes-generique',
            NotificationSubscription::ALL_ACTION,
            false
        );

        $this->setPostInfo([
            'id_u' => 1,
            'id_e' => 1,
            'type' => 'actes-generique',
        ]);

        \ob_start();
        $this->getUtilisateurControler()->notificationAction();
        \ob_get_clean();
        static::assertSame(
            'UtilisateurNotification',
            $utilisateurControler->getViewParameterByKey('template_milieu')
        );
    }

    /**
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function testNotificationModifByOther(): void
    {
        $utilisateurControler = $this->getUtilisateurControler();
        $utilisateurControler->getNotificationService()->subscribe(
            2,
            1,
            'actes-generique',
            NotificationSubscription::ALL_ACTION,
            false
        );

        $this->setPostInfo([
            'id_u' => 2,
            'id_e' => 1,
            'type' => 'actes-generique',
        ]);

        $this->expectException(LastErrorException::class);
        $this->getUtilisateurControler()->notificationAction();
        static::assertLastMessage("Vous ne pouvez pas modifer les notifications d'un autre utilisateur",);
    }

    /**
     * @throws UnrecoverableException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function testDoNotificationModifBySelf(): void
    {
        $utilisateurControler = $this->getUtilisateurControler();
        $utilisateurControler->getNotificationService()->subscribe(
            1,
            1,
            'actes-generique',
            'creation',
            false
        );
        \ob_start();
        $utilisateurControler->moiAction();
        \ob_get_clean();
        $this->setPostInfo([
            'id_e' => 1,
            'type' => 'actes-generique',
            'id_u' => 1,
            'modification' => [
                'name' => 'modification',
                'type' => 'checkbox',
                'value' => 'on',
                'checked' => true,
            ]
        ]);

        try {
            $this->getUtilisateurControler()->doNotificationEditAction();
        } catch (LastMessageException $e) {
            static::assertStringContainsString(
                'Les notifications ont été modifiées',
                $e->getMessage()
            );
        }

        \ob_start();
        $utilisateurControler->moiAction();
        \ob_get_clean();
        static::assertEquals(
            [
                '1-actes-generique' => [
                'id_n' => 2,
                'id_u' => 1,
                'id_e' => 1,
                'type' => 'actes-generique',
                'action' => [
                  0 => 'En cours de rédaction'
                ],
                'daily_digest' => 0,
                'denomination' => 'Bourg-en-Bresse',
                'type_name' => 'Actes (générique) - déprécié'
                ]
            ],
            $utilisateurControler->getViewParameterByKey('notification_list')
        );
    }

    public function testBeforeActionWithInvalidIdU(): void
    {
        $this->setGetInfo(['id_u' => 99999]);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("L'utilisateur n'existe pas");
        $this->getUtilisateurControler()->_beforeAction();
    }

    public function testConfirmInvalidPassword(): void
    {
        $this->setGetInfo(['password' => 'unknown']);
        $this->getUtilisateurControler()->modifEmailConfirmAction();

        $this->expectOutputRegex('#Ce lien de confirmation est invalide#');
    }

    public function testConfirmValidPassword(): void
    {
        $id_u = $this->authenticateNewUserWithPermission(['changement-email:edition']);
        $password = $this->getObjectInstancier()
            ->getInstance(UserEmailChangeService::class)
            ->createRequest($id_u, 'newmail@example.invalid');
        $this->setGetInfo(['password' => $password]);
        $this->getUtilisateurControler()->modifEmailConfirmAction();

        $this->expectOutputRegex('#Votre email a été validé#');
        self::assertNull(
            $this->getObjectInstancier()->getInstance(UserEmailChangeService::class)->getValidRequest($password)
        );
        self::assertCount(
            1,
            $this->getObjectInstancier()->getInstance(DocumentSQL::class)->getAllIdByType('changement-email')
        );
    }

    /**
     * @throws ConflictException
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function testModifEmailEscapesInput(): void
    {
        unset($_SESSION[LastMessage::DEFAULT_SESSION_KEY]);
        $_SESSION[LastError::DEFAULT_SESSION_KEY] = 'Erreur';
        $_SESSION['last_post'] = ['email' => "'><script>alert(1)</script>"];
        $utilisateurControler = $this->getUtilisateurControler();
        $this->authenticateNewUserWithPermission(['entite:lecture']);

        $this->expectOutputRegex("/value='&#039;&gt;&lt;script&gt;/");
        $utilisateurControler->modifEmailAction();
    }
}
