<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use Exception;
use MailerTransportTestingTrait;
use NotFoundException;
use Pastell\Service\Utilisateur\PasswordResetMailService;
use PastellTestCase;
use UtilisateurSQL;

final class PasswordResetMailServiceTest extends PastellTestCase
{
    use MailerTransportTestingTrait;

    private function getPasswordResetMailService(): PasswordResetMailService
    {
        return $this->getObjectInstancier()->getInstance(PasswordResetMailService::class);
    }

    /**
     * @throws Exception
     */
    public function testSendResetMail(): void
    {
        $this->setMailerTransportForTesting();

        $this->getPasswordResetMailService()->sendResetMail(self::ID_U_ADMIN);

        $this->assertMessageContainsString('Subject: [Pastell]');
        $this->assertMessageContainsString('To: eric@sigmalis.com');
        $this->assertMessageContainsString('From: Pastell <test@libriciel.invalid>');
        $this->assertMessageContainsString('/Connexion/changementMdp?mail_verif=');
        $this->assertMessageContainsString('<strong>admin</strong>');
        self::assertNotEmpty(
            $this->getObjectInstancier()->getInstance(UtilisateurSQL::class)
                ->getInfo(self::ID_U_ADMIN)['mail_verif_password']
        );
    }

    /**
     * @throws Exception
     */
    public function testSendResetMailUnknownUser(): void
    {
        $this->expectException(NotFoundException::class);
        $this->getPasswordResetMailService()->sendResetMail(999);
    }
}
