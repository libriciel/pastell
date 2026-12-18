<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use Exception;
use NotFoundException;
use Pastell\Service\Utilisateur\PasswordResetService;
use Pastell\Service\Utilisateur\UserInfoService;
use PastellTestCase;
use UtilisateurSQL;

final class UserInfoServiceTest extends PastellTestCase
{
    private function getUserInfoService(): UserInfoService
    {
        return $this->getObjectInstancier()->getInstance(UserInfoService::class);
    }

    /**
     * @throws Exception
     */
    public function testGetUserFromId(): void
    {
        self::assertSame('admin', $this->getUserInfoService()->getUserFromData(['id_u' => 1])['login']);
    }

    /**
     * @throws NotFoundException
     */
    public function testGetExistingInfo(): void
    {
        self::assertSame('admin', $this->getUserInfoService()->getExistingInfo(1)['login']);
    }

    public function testGetExistingInfoUnknownUser(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("L'utilisateur n'existe pas : {id_u=42}");
        $this->getUserInfoService()->getExistingInfo(42);
    }

    /**
     * @throws Exception
     */
    public function testGetUserFromLogin(): void
    {
        self::assertSame(1, (int)$this->getUserInfoService()->getUserFromData(['login' => 'admin'])['id_u']);
    }

    /**
     * @throws Exception
     */
    public function testGetUserUnknownId(): void
    {
        $this->expectException(NotFoundException::class);
        $this->getUserInfoService()->getUserFromData(['id_u' => 42]);
    }

    /**
     * @throws Exception
     */
    public function testGetUserUnknownLogin(): void
    {
        $this->expectException(NotFoundException::class);
        $this->getUserInfoService()->getUserFromData(['login' => 'unknown']);
    }

    /**
     * @throws Exception
     */
    public function testGetUserWithoutData(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Aucun paramètre permettant la recherche de l'utilisateur n'a été renseigné");
        $this->getUserInfoService()->getUserFromData([]);
    }

    public function testIsEnabled(): void
    {
        self::assertTrue($this->getUserInfoService()->isEnabled(self::ID_U_ADMIN));
        $this->getObjectInstancier()->getInstance(UtilisateurSQL::class)->disable(self::ID_U_ADMIN);
        self::assertFalse($this->getUserInfoService()->isEnabled(self::ID_U_ADMIN));
    }

    public function testGetInfo(): void
    {
        self::assertSame('admin', $this->getUserInfoService()->getInfo(self::ID_U_ADMIN)['login']);
        self::assertSame('admin', $this->getUserInfoService()->getInfoByLogin('admin')['login']);
        self::assertNull($this->getUserInfoService()->getInfo(999));
        self::assertNull($this->getUserInfoService()->getInfoByLogin('unknown'));
    }

    public function testGetIdFromLogin(): void
    {
        self::assertSame(self::ID_U_ADMIN, $this->getUserInfoService()->getIdFromLogin('admin'));
        self::assertNull($this->getUserInfoService()->getIdFromLogin('unknown'));
    }

    public function testIdByLoginOrEmail(): void
    {
        self::assertSame(self::ID_U_ADMIN, $this->getUserInfoService()->getIdByLoginOrEmail('admin'));
        self::assertNull($this->getUserInfoService()->getIdByLoginOrEmail('unknown'));
    }

    public function testIdByResetToken(): void
    {
        $token = $this->getObjectInstancier()->getInstance(PasswordResetService::class)
            ->generateResetToken(self::ID_U_ADMIN);
        self::assertSame(self::ID_U_ADMIN, $this->getUserInfoService()->getIdByPasswordResetToken($token, 1800));
        self::assertNull($this->getUserInfoService()->getIdByPasswordResetToken('unknown', 1800));
    }
}
