<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use Date;
use DocumentSQL;
use MailerTransportTestingTrait;
use Pastell\Service\Utilisateur\UserCreationService;
use Pastell\Service\Utilisateur\UserEmailChangeService;
use Pastell\Service\Utilisateur\UserPasswordService;
use Pastell\Service\Utilisateur\UtilisateurRoleService;
use PastellTestCase;
use RoleSQL;
use UnrecoverableException;
use UtilisateurNewEmailSQL;

final class UserEmailChangeServiceTest extends PastellTestCase
{
    use MailerTransportTestingTrait;

    private const EMAIL = 'newmail@example.invalid';
    private const PASSWORD = 'abc1234';

    private function getUserEmailChangeService(): UserEmailChangeService
    {
        return $this->getObjectInstancier()->getInstance(UserEmailChangeService::class);
    }

    private function createUserAllowedToChangeEmail(): int
    {
        $this->getObjectInstancier()->getInstance(RoleSQL::class)->updateDroit(
            'change_email_role',
            ['changement-email:edition']
        );
        $id_u = $this->getObjectInstancier()->getInstance(UserCreationService::class)->create(
            'change_email_login',
            'user@example.invalid',
            'user',
            'user',
            self::ID_E_COL,
        );
        $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)->addRole(
            $id_u,
            'change_email_role',
            self::ID_E_COL
        );
        return $id_u;
    }

    public function testCreateRequest(): void
    {
        $password = $this->getUserEmailChangeService()->createRequest(1, self::EMAIL);

        $request_info = $this->getUserEmailChangeService()->getValidRequest($password);
        self::assertSame(self::EMAIL, $request_info['email']);
        self::assertSame(1, (int)$request_info['id_u']);
    }

    public function testCreateRequestReplacesPrevious(): void
    {
        $old_password = $this->getUserEmailChangeService()->createRequest(1, 'old@example.invalid');
        $password = $this->getUserEmailChangeService()->createRequest(1, self::EMAIL);

        self::assertNull($this->getUserEmailChangeService()->getValidRequest($old_password));
        self::assertSame(self::EMAIL, $this->getUserEmailChangeService()->getValidRequest($password)['email']);
    }

    public function testGetExpiredRequest(): void
    {
        $this->getObjectInstancier()->getInstance(UtilisateurNewEmailSQL::class)->insert(
            1,
            self::EMAIL,
            self::PASSWORD,
            date(Date::DATE_ISO, strtotime('-2 days'))
        );

        self::assertNull($this->getUserEmailChangeService()->getValidRequest(self::PASSWORD));
    }

    public function testDeleteRequest(): void
    {
        $password = $this->getUserEmailChangeService()->createRequest(1, self::EMAIL);
        $this->getUserEmailChangeService()->deleteRequest(1);

        self::assertNull($this->getUserEmailChangeService()->getValidRequest($password));
    }

    public function testGetUnknownRequest(): void
    {
        self::assertNull($this->getUserEmailChangeService()->getValidRequest('unknown'));
    }

    public function testConfirmRequest(): void
    {
        $id_u = $this->createUserAllowedToChangeEmail();
        $password = $this->getUserEmailChangeService()->createRequest($id_u, self::EMAIL);

        self::assertTrue($this->getUserEmailChangeService()->confirmRequest($password));
        self::assertNull($this->getUserEmailChangeService()->getValidRequest($password));

        $documentSQL = $this->getObjectInstancier()->getInstance(DocumentSQL::class);
        $id_d_list = $documentSQL->getAllIdByType('changement-email');
        self::assertCount(1, $id_d_list);
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d_list[0]['id_d']);
        self::assertSame(self::EMAIL, $donneesFormulaire->get('email_demande'));
    }

    public function testConfirmUnknownRequest(): void
    {
        self::assertFalse($this->getUserEmailChangeService()->confirmRequest('unknown'));
    }

    public function testRequestChange(): void
    {
        $this->setMailerTransportForTesting();
        $this->getObjectInstancier()->getInstance(UserPasswordService::class)->setPassword(1, self::PASSWORD);

        $this->getUserEmailChangeService()->requestChange(1, self::PASSWORD, self::EMAIL);

        $this->assertMessageContainsString('Subject: [Pastell] Changement de mail sur Pastell');
        self::assertSame(
            self::EMAIL,
            $this->getMailerTransport()->getSentMessage()->getEnvelope()->getRecipients()[0]->getAddress()
        );
    }

    public function testRequestChangeWrongPassword(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Le mot de passe est incorrect.');
        $this->getUserEmailChangeService()->requestChange(1, 'wrong', self::EMAIL);
    }

    public function testRequestChangeInvalidEmail(): void
    {
        $this->getObjectInstancier()->getInstance(UserPasswordService::class)->setPassword(1, self::PASSWORD);

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("L'email que vous avez saisi ne semble pas être valide");
        $this->getUserEmailChangeService()->requestChange(1, self::PASSWORD, 'foo');
    }
}
