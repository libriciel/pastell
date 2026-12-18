<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use ConflictException;
use Pastell\Service\Utilisateur\PasswordInvalidationService;
use Pastell\Service\Utilisateur\PasswordInvalidationStatus;
use Pastell\Service\Utilisateur\SessionStatus;
use Pastell\Service\Utilisateur\UserCreationService;
use Pastell\Service\Utilisateur\UserPasswordService;
use Pastell\Service\Utilisateur\UserTokenService;
use PastellTestCase;
use UnrecoverableException;
use UserTokenSQL;
use UtilisateurSQL;

final class PasswordInvalidationServiceTest extends PastellTestCase
{
    private const PASSWORD = 'N3w-P@ssw0rd-N3w-P@ssw0rd';

    private PasswordInvalidationService $passwordInvalidationService;
    private UserPasswordService $userPasswordService;
    private int $id_u;

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->passwordInvalidationService = $this->getObjectInstancier()->getInstance(
            PasswordInvalidationService::class
        );
        $this->userPasswordService = $this->getObjectInstancier()->getInstance(UserPasswordService::class);
        $this->id_u = $this->getObjectInstancier()->getInstance(UserCreationService::class)->create(
            'johndoe',
            'johndoe@example.invalid',
            'John',
            'Doe',
            1,
            self::PASSWORD,
        );
        $this->userPasswordService->setPassword(1, self::PASSWORD);
    }

    public function testInvalidate(): void
    {
        $this->passwordInvalidationService->invalidate($this->id_u);

        self::assertFalse($this->userPasswordService->verifyPassword($this->id_u, self::PASSWORD));
        self::assertFalse($this->userPasswordService->verifyPassword($this->id_u, ''));
        self::assertTrue($this->userPasswordService->verifyPassword(1, self::PASSWORD));
        self::assertSame(
            'Mot de passe de johndoe (' . $this->id_u . ') invalidé',
            $this->getJournalConsultationService()->getList(0, '', '', 0, 0, 100)[0]['message']
        );
    }

    public function testInvalidateUnknownUser(): void
    {
        self::assertSame(PasswordInvalidationStatus::NOT_FOUND, $this->passwordInvalidationService->invalidate(42));
    }

    public function testInvalidateClearsResetToken(): void
    {
        $this->getObjectInstancier()->getInstance(UtilisateurSQL::class)->reinitPassword($this->id_u, 'reset-token');

        $this->passwordInvalidationService->invalidate($this->id_u);

        self::assertNull($this->getObjectInstancier()->getInstance(UtilisateurSQL::class)->getIdByVerifPassword('reset-token'));
    }

    public function testSessionInvalidated(): void
    {
        $connected_at = time() - 10;
        self::assertSame(
            SessionStatus::VALID,
            $this->passwordInvalidationService->getSessionStatus($this->id_u, $connected_at)
        );

        $this->passwordInvalidationService->invalidate($this->id_u);

        self::assertSame(
            SessionStatus::INVALIDATED,
            $this->passwordInvalidationService->getSessionStatus($this->id_u, $connected_at)
        );
        self::assertSame(
            SessionStatus::VALID,
            $this->passwordInvalidationService->getSessionStatus($this->id_u, time() + 10)
        );
        self::assertSame(SessionStatus::VALID, $this->passwordInvalidationService->getSessionStatus(1, $connected_at));
    }

    public function testSessionDisabled(): void
    {
        $this->getObjectInstancier()->getInstance(UtilisateurSQL::class)->disable($this->id_u);

        self::assertSame(SessionStatus::DISABLED, $this->passwordInvalidationService->getSessionStatus($this->id_u, 0));
        self::assertSame(SessionStatus::DISABLED, $this->passwordInvalidationService->getSessionStatus(42, 0));
    }

    public function testInvalidateByEntity(): void
    {
        self::assertSame(1, $this->passwordInvalidationService->invalidateByEntity(1));

        self::assertFalse($this->userPasswordService->verifyPassword($this->id_u, self::PASSWORD));
        self::assertTrue($this->userPasswordService->verifyPassword(1, self::PASSWORD));
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     */
    public function testInvalidateWithChildren(): void
    {
        $id_u_child = $this->getObjectInstancier()->getInstance(UserCreationService::class)->create(
            'janedoe',
            'janedoe@example.invalid',
            'Jane',
            'Doe',
            2,
            self::PASSWORD,
        );

        self::assertSame(1, $this->passwordInvalidationService->invalidateByEntity(1));
        self::assertTrue($this->userPasswordService->verifyPassword($id_u_child, self::PASSWORD));

        self::assertSame(2, $this->passwordInvalidationService->invalidateByEntity(1, true));
        self::assertFalse($this->userPasswordService->verifyPassword($id_u_child, self::PASSWORD));
    }

    public function testInvalidateAll(): void
    {
        self::assertSame(3, $this->passwordInvalidationService->invalidateAll());

        self::assertFalse($this->userPasswordService->verifyPassword($this->id_u, self::PASSWORD));
        self::assertFalse($this->userPasswordService->verifyPassword(1, self::PASSWORD));
    }

    public function testInvalidateKeepsTokens(): void
    {
        $this->getObjectInstancier()->getInstance(UserTokenService::class)->createToken($this->id_u, 'token');

        $this->passwordInvalidationService->invalidate($this->id_u);

        self::assertCount(1, $this->getObjectInstancier()->getInstance(UserTokenSQL::class)->getTokensOfUser($this->id_u));
    }

    public function testInvalidateWithTokens(): void
    {
        $this->getObjectInstancier()->getInstance(UserTokenService::class)->createToken($this->id_u, 'token');

        $this->passwordInvalidationService->invalidate($this->id_u, true);

        self::assertEmpty($this->getObjectInstancier()->getInstance(UserTokenSQL::class)->getTokensOfUser($this->id_u));
        self::assertSame(
            'Mot de passe de johndoe (' . $this->id_u . ') invalidé et jetons API supprimés',
            $this->getJournalConsultationService()->getList(0, '', '', 0, 0, 100)[0]['message']
        );
    }

    public function testLdapSessionInvalidated(): void
    {
        $this->associateGlobalConnector((int)$this->createConnector('ldap-verification', 'LDAP', 0)['id_ce']);
        $connected_at = time() - 10;

        self::assertSame(
            PasswordInvalidationStatus::INVALIDATED,
            $this->passwordInvalidationService->invalidate($this->id_u)
        );
        self::assertFalse($this->userPasswordService->verifyPassword($this->id_u, self::PASSWORD));
        self::assertSame(
            SessionStatus::INVALIDATED,
            $this->passwordInvalidationService->getSessionStatus($this->id_u, $connected_at)
        );
    }
}
