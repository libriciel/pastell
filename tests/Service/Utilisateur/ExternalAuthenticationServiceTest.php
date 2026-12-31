<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use AuthenticationConnecteur;
use ConnecteurFactory;
use Exception;
use LDAPVerification;
use Pastell\Service\Utilisateur\ExternalAuthenticationService;
use PastellTestCase;
use PHPUnit\Framework\MockObject\MockObject;
use UnauthorizedException;

final class ExternalAuthenticationServiceTest extends PastellTestCase
{
    private function getExternalAuthenticationService(): ExternalAuthenticationService
    {
        return $this->getObjectInstancier()->getInstance(ExternalAuthenticationService::class);
    }

    private function getAuthenticationConnecteur(string|false $login): AuthenticationConnecteur&MockObject
    {
        $authenticationConnecteur = $this->createMock(AuthenticationConnecteur::class);
        $authenticationConnecteur->method('authenticate')->willReturn($login);
        $authenticationConnecteur->method('getExternalSystemName')->willReturn('CAS');
        return $authenticationConnecteur;
    }

    public function testNoAuthenticationConnecteur(): void
    {
        self::assertNull($this->getExternalAuthenticationService()->getAuthenticationConnecteur());
    }

    public function testGetAuthenticationConnecteur(): void
    {
        $authenticationConnecteur = $this->getAuthenticationConnecteur('admin');
        $connecteurFactory = $this->createMock(ConnecteurFactory::class);
        $connecteurFactory
            ->method('getGlobalConnecteur')
            ->with(AuthenticationConnecteur::CONNECTEUR_TYPE_ID)
            ->willReturn($authenticationConnecteur);
        $this->getObjectInstancier()->setInstance(ConnecteurFactory::class, $connecteurFactory);

        self::assertSame(
            $authenticationConnecteur,
            $this->getExternalAuthenticationService()->getAuthenticationConnecteur()
        );
    }

    /**
     * @throws Exception
     */
    public function testAuthenticate(): void
    {
        self::assertSame(
            self::ID_U_ADMIN,
            $this->getExternalAuthenticationService()->authenticate($this->getAuthenticationConnecteur('admin'), false)
        );
    }

    /**
     * @throws Exception
     */
    public function testAuthenticateWithoutLogin(): void
    {
        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage("Le serveur CAS n'a pas donné de login");
        $this->getExternalAuthenticationService()->authenticate($this->getAuthenticationConnecteur(false), false);
    }

    /**
     * @throws Exception
     */
    public function testAuthenticateUnknownLogin(): void
    {
        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Votre login unknown est inconnu sur Pastell (CAS)');
        $this->getExternalAuthenticationService()->authenticate($this->getAuthenticationConnecteur('unknown'), false);
    }

    /**
     * @throws Exception
     */
    public function testAuthenticateUnknownInLdap(): void
    {
        $ldapVerification = $this->createMock(LDAPVerification::class);
        $ldapVerification->method('getEntry')->willReturn(false);
        $connecteurFactory = $this->createMock(ConnecteurFactory::class);
        $connecteurFactory
            ->method('getGlobalConnecteur')
            ->with(LDAPVerification::CONNECTEUR_TYPE_ID)
            ->willReturn($ldapVerification);
        $this->getObjectInstancier()->setInstance(ConnecteurFactory::class, $connecteurFactory);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas vous connecter car vous êtes inconnu sur l'annuaire LDAP");
        $this->getExternalAuthenticationService()->authenticate($this->getAuthenticationConnecteur('admin'), false);
    }
}
