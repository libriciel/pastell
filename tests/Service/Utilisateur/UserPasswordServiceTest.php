<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use Pastell\Service\Utilisateur\UserPasswordService;
use PastellTestCase;
use UnrecoverableException;

final class UserPasswordServiceTest extends PastellTestCase
{
    private const STRONG_PASSWORD = 'D@iw3DDf41Nl$DXzMJL!Uc2Yo';

    private function getUserPasswordService(): UserPasswordService
    {
        return $this->getObjectInstancier()->getInstance(UserPasswordService::class);
    }

    public function testVerifyPassword(): void
    {
        $this->getUserPasswordService()->setPassword(1, 'N3w-P@ssw0rd');

        self::assertTrue($this->getUserPasswordService()->verifyPassword(1, 'N3w-P@ssw0rd'));
    }

    public function testVerifyWrongPassword(): void
    {
        $this->getUserPasswordService()->setPassword(1, 'N3w-P@ssw0rd');

        self::assertFalse($this->getUserPasswordService()->verifyPassword(1, 'wrong'));
    }

    public function testVerifyPasswordUnknownUser(): void
    {
        self::assertFalse($this->getUserPasswordService()->verifyPassword(42, 'N3w-P@ssw0rd'));
    }

    public function testChangePassword(): void
    {
        $this->getUserPasswordService()->setPassword(1, 'old');

        $this->getUserPasswordService()->changePassword(1, 'old', self::STRONG_PASSWORD);

        self::assertTrue($this->getUserPasswordService()->verifyPassword(1, self::STRONG_PASSWORD));
    }

    public function testChangePasswordWrongOld(): void
    {
        $this->getUserPasswordService()->setPassword(1, 'old');

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Votre ancien mot de passe est incorrecte');
        $this->getUserPasswordService()->changePassword(1, 'wrong', self::STRONG_PASSWORD);
    }

    public function testChangePasswordTooWeak(): void
    {
        $this->getUserPasswordService()->setPassword(1, 'old');

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Le mot de passe n'a pas été changé");
        $this->getUserPasswordService()->changePassword(1, 'old', 'weak');
    }
}
