<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use ConflictException;
use NotFoundException;
use NotificationDigestSQL;
use Pastell\Service\Utilisateur\UserUpdateService;
use PastellTestCase;
use UnrecoverableException;
use UtilisateurSQL;

class UserUpdateServiceTest extends PastellTestCase
{
    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testUpdate(): void
    {
        $userUpdateService = $this->getObjectInstancier()->getInstance(UserUpdateService::class);

        $userId = $userUpdateService->update(
            1,
            'admin',
            'email@example.org',
            'firstname',
            'lastname',
        );

        $user = $this->getObjectInstancier()->getInstance(UtilisateurSQL::class)->getInfo($userId);

        static::assertSame('admin', $user['login']);
        static::assertSame('email@example.org', $user['email']);
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testUpdateSyncsNotificationDigestEmail(): void
    {
        $notificationDigestSQL = $this->getObjectInstancier()->getInstance(NotificationDigestSQL::class);
        $notificationDigestSQL->add('eric@sigmalis.com', 1, 'id-d-fake', 'action-fake', 'type-fake', 'message-fake');

        $this->getObjectInstancier()->getInstance(UserUpdateService::class)->update(
            1,
            'admin',
            'new@example.com',
            'Eric',
            'Pommateau',
        );

        $all = $notificationDigestSQL->getAll();
        static::assertArrayHasKey('new@example.com', $all);
        static::assertArrayNotHasKey('eric@sigmalis.com', $all);
    }

    public function testDisableThenEnable(): void
    {
        $utilisateurSQL = $this->getObjectInstancier()->getInstance(UtilisateurSQL::class);
        $service = $this->getObjectInstancier()->getInstance(UserUpdateService::class);

        $message = $service->disable(2);
        static::assertFalse($utilisateurSQL->isEnabled(2));
        static::assertStringContainsString('a été désactivé', $message);

        $message = $service->enable(2);
        static::assertTrue($utilisateurSQL->isEnabled(2));
        static::assertStringContainsString('a été activé', $message);
    }

    /**
     * @throws NotFoundException
     */
    public function testUpdateEmail(): void
    {
        $this->getObjectInstancier()->getInstance(UserUpdateService::class)
            ->updateEmail(self::ID_U_ADMIN, 'johndoe@example.invalid');
        self::assertSame(
            'johndoe@example.invalid',
            $this->getObjectInstancier()->getInstance(UtilisateurSQL::class)->getInfo(self::ID_U_ADMIN)['email']
        );
    }

    public function testUpdateEmailUnknownUser(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("L'utilisateur n'existe pas : {id_u=999}");
        $this->getObjectInstancier()->getInstance(UserUpdateService::class)
            ->updateEmail(999, 'johndoe@example.invalid');
    }
}
