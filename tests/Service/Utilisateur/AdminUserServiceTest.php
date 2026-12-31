<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use ConflictException;
use Exception;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use NotificationDigestSQL;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Utilisateur\AdminUserService;
use Pastell\Service\Utilisateur\UserInfoService;
use Pastell\Service\Utilisateur\UtilisateurRoleService;
use PastellTestCase;
use RoleSQL;
use UnrecoverableException;

final class AdminUserServiceTest extends PastellTestCase
{
    private AdminUserService $adminUserService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminUserService = $this->getObjectInstancier()->getInstance(AdminUserService::class);
    }

    public function testRefreshAdminRole(): void
    {
        $roleSQL = $this->getObjectInstancier()->getInstance(RoleSQL::class);
        $roleSQL->deleteAllDroit(AdminUserService::ADMIN_ROLE);

        $this->adminUserService->refreshAdminRole();

        $droit_list = $roleSQL->getDroitList(AdminUserService::ADMIN_ROLE);
        self::assertContains('entite:edition', $droit_list);
        self::assertNotContains('mailsec-destinataire:lecture', $droit_list);
        self::assertNotContains('mailsec-bidir-reponse:lecture', $droit_list);
        self::assertNotContains('changement-email:lecture', $droit_list);
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     * @throws Exception
     */
    public function testCreate(): void
    {
        $id_u = $this->adminUserService->create('admin2', 'admin2@example.invalid', 'D@iw3DDf41Nl$DXzMJL!Uc2Yo');

        self::assertTrue(
            $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)
                ->hasRole($id_u, AdminUserService::ADMIN_ROLE, RootEntity::ID_E)
        );
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     * @throws Exception
     */
    public function testCreateExistingLogin(): void
    {
        $this->expectException(ConflictException::class);
        $this->adminUserService->create('admin', 'admin@example.invalid', 'D@iw3DDf41Nl$DXzMJL!Uc2Yo');
    }

    /**
     * @throws UnrecoverableException
     */
    public function testCreateOrUpdateCreates(): void
    {
        $this->adminUserService->createOrUpdate('foo', 'foo@example.invalid');

        $user_info = $this->getObjectInstancier()->getInstance(UserInfoService::class)->getInfoByLogin('foo');
        self::assertSame('foo@example.invalid', $user_info['email']);
        self::assertTrue(
            $this->getObjectInstancier()->getInstance(TestHandler::class)->hasRecordThatMatches(
                "/^Mot de passe de l'administrateur : .+$/",
                Level::Info
            )
        );
    }

    /**
     * @throws UnrecoverableException
     */
    public function testUpdatesExistingAdminEmail(): void
    {
        $notificationDigestSQL = $this->getObjectInstancier()->getInstance(NotificationDigestSQL::class);
        $notificationDigestSQL->add('eric@sigmalis.com', 1, 'id-d-fake', 'action-fake', 'type-fake', 'message-fake');

        $this->adminUserService->createOrUpdate('admin', 'new@example.invalid');

        $all = $notificationDigestSQL->getAll();
        self::assertArrayHasKey('new@example.invalid', $all);
        self::assertArrayNotHasKey('eric@sigmalis.com', $all);
    }
}
