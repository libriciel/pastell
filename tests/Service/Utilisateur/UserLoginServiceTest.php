<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use Authentification;
use AuthenticationConnecteur;
use ConnecteurFactory;
use DateTimeImmutable;
use LDAPVerification;
use NotFoundException;
use Pastell\Service\LoginAttemptLimit;
use Pastell\Service\Utilisateur\UserCertificateService;
use Pastell\Service\Utilisateur\UserLoginService;
use PastellTestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\RateLimiter\RateLimit;
use UnauthorizedException;
use UnrecoverableException;

final class UserLoginServiceTest extends PastellTestCase
{
    private LoginAttemptLimit&MockObject $loginAttemptLimit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->loginAttemptLimit = $this->createMock(LoginAttemptLimit::class);
        $this->loginAttemptLimit
            ->method('getRateLimit')
            ->willReturn(new RateLimit(5, new DateTimeImmutable(), true, 5));
        $this->getObjectInstancier()->setInstance(LoginAttemptLimit::class, $this->loginAttemptLimit);
    }

    private function getUserLoginService(): UserLoginService
    {
        return $this->getObjectInstancier()->getInstance(UserLoginService::class);
    }

    private function setGlobalConnecteur(string $type, object $connecteur): void
    {
        $connecteurFactory = $this->createMock(ConnecteurFactory::class);
        $connecteurFactory
            ->method('getGlobalConnecteur')
            ->willReturnCallback(static fn(string $connecteur_type) => $connecteur_type === $type ? $connecteur : false);
        $this->getObjectInstancier()->setInstance(ConnecteurFactory::class, $connecteurFactory);
    }

    /**
     * @throws UnauthorizedException
     * @throws UnrecoverableException
     */
    public function testCheckCredentials(): void
    {
        $this->loginAttemptLimit->expects(self::once())->method('resetLoginAttempt')->with('admin');
        self::assertSame(self::ID_U_ADMIN, $this->getUserLoginService()->checkCredentials('admin', 'admin'));
    }

    /**
     * @throws UnrecoverableException
     */
    public function testCheckCredentialsWrongPassword(): void
    {
        $this->loginAttemptLimit->expects(self::once())->method('consumeLoginAttempt')->with('admin');
        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Identifiant ou mot de passe incorrect.');
        $this->getUserLoginService()->checkCredentials('admin', 'wrong');
    }

    /**
     * @throws UnrecoverableException
     */
    public function testCheckCredentialsUnknownLogin(): void
    {
        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Identifiant ou mot de passe incorrect.');
        $this->getUserLoginService()->checkCredentials('unknown', 'admin');
    }

    /**
     * @throws UnrecoverableException
     */
    public function testTooManyAttempts(): void
    {
        $loginAttemptLimit = $this->createMock(LoginAttemptLimit::class);
        $loginAttemptLimit
            ->method('getRateLimit')
            ->willReturn(new RateLimit(0, new DateTimeImmutable(), false, 5));
        $this->getObjectInstancier()->setInstance(LoginAttemptLimit::class, $loginAttemptLimit);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Trop de tentatives de connexion, veuillez réessayer plus tard.');
        $this->getUserLoginService()->checkCredentials('admin', 'admin');
    }

    /**
     * @throws UnrecoverableException
     */
    public function testCheckCredentialsExternalAuthentication(): void
    {
        $authenticationConnecteur = $this->createMock(AuthenticationConnecteur::class);
        $authenticationConnecteur->method('getExternalSystemName')->willReturn('CAS');
        $this->setGlobalConnecteur(AuthenticationConnecteur::CONNECTEUR_TYPE_ID, $authenticationConnecteur);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage("Veuillez utiliser le serveur CAS pour l'authentification");
        $this->getUserLoginService()->checkCredentials('eric', 'password');
    }

    /**
     * @throws UnrecoverableException
     */
    public function testUnknownInLdap(): void
    {
        $ldapVerification = $this->createMock(LDAPVerification::class);
        $ldapVerification->method('verifLDAP')->willReturn(false);
        $this->setGlobalConnecteur(LDAPVerification::CONNECTEUR_TYPE_ID, $ldapVerification);

        $this->loginAttemptLimit->expects(self::once())->method('consumeLoginAttempt')->with('eric');
        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas vous connecter car vous êtes inconnu sur l'annuaire LDAP");
        $this->getUserLoginService()->checkCredentials('eric', 'password');
    }

    /**
     * @throws UnrecoverableException
     */
    public function testWrongLdapPassword(): void
    {
        $ldapVerification = $this->createMock(LDAPVerification::class);
        $ldapVerification->method('verifLDAP')->willReturn(true);
        $ldapVerification->method('verifLogin')->willReturn(false);
        $this->setGlobalConnecteur(LDAPVerification::CONNECTEUR_TYPE_ID, $ldapVerification);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Identifiant ou mot de passe incorrect. (LDAP)');
        $this->getUserLoginService()->checkCredentials('eric', 'password');
    }

    /**
     * @throws UnauthorizedException
     * @throws UnrecoverableException
     */
    public function testCheckCredentialsWithLdap(): void
    {
        $ldapVerification = $this->createMock(LDAPVerification::class);
        $ldapVerification->method('verifLDAP')->willReturn(true);
        $ldapVerification->method('verifLogin')->willReturn(true);
        $this->setGlobalConnecteur(LDAPVerification::CONNECTEUR_TYPE_ID, $ldapVerification);

        self::assertSame(2, $this->getUserLoginService()->checkCredentials('eric', 'password'));
    }

    /**
     * @throws UnrecoverableException
     */
    public function testCheckCredentialsWithoutCertificate(): void
    {
        $certificate = $this->getCertificateFixture();
        $this->getObjectInstancier()
            ->getInstance(UserCertificateService::class)
            ->setCertificate(self::ID_U_ADMIN, $certificate);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Vous devez avoir un certificat valide pour ce compte');
        $this->getUserLoginService()->checkCredentials('admin', 'admin');
    }

    /**
     * @throws NotFoundException
     */
    public function testLogin(): void
    {
        $authentification = $this->getObjectInstancier()->getInstance(Authentification::class);
        $authentification->deconnexion();

        $this->getUserLoginService()->login(self::ID_U_ADMIN, '127.0.0.1');

        self::assertSame(self::ID_U_ADMIN, $authentification->getId());
        self::assertSame(
            "Eric Pommateau s'est connecté depuis l'adresse 127.0.0.1",
            $this->getJournalSQL()->getAll()[0]['message']
        );
    }

    /**
     * @throws NotFoundException
     */
    public function testLoginWithExternalSystem(): void
    {
        $this->getUserLoginService()->loginWithExternalSystem(self::ID_U_ADMIN, 'CAS', '127.0.0.1');
        self::assertSame(
            "Eric Pommateau s'est connecté via CAS depuis l'adresse 127.0.0.1",
            $this->getJournalSQL()->getAll()[0]['message']
        );
    }

    /**
     * @throws NotFoundException
     */
    public function testLoginWithCertificate(): void
    {
        $this->getUserLoginService()->loginWithCertificate(self::ID_U_ADMIN, '127.0.0.1');
        self::assertSame(
            "Eric Pommateau s'est connecté automatiquement depuis l'adresse 127.0.0.1",
            $this->getJournalSQL()->getAll()[0]['message']
        );
    }

    public function testLoginUnknownUser(): void
    {
        $this->expectException(NotFoundException::class);
        $this->getUserLoginService()->login(999, '127.0.0.1');
    }
}
