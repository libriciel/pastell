<?php

use Pastell\Service\LoginAttemptLimit;
use Symfony\Component\RateLimiter\RateLimit;

class ConnexionControlerTest extends ControlerTestCase
{
    use MailerTransportTestingTrait;

    /**
     * @var ConnexionControler
     */
    private $connexionControler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connexionControler = $this->getControlerInstance(ConnexionControler::class);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function testNotConnected()
    {
        $this->expectException(LastMessageException::class);
        $this->getObjectInstancier()->getInstance(Authentification::class)->deconnexion();
        $this->connexionControler->verifConnected();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function testConnexion()
    {
        $this->getObjectInstancier()->getInstance(Authentification::class)->connexion('admin', 1);
        $this->assertTrue($this->connexionControler->verifConnected());
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function testConnexionAction()
    {
        $this->expectOutputRegex("#Veuillez saisir vos identifiants de connexion#");
        $this->connexionControler->connexionAction();
    }

    public function testConnexionAdminAction()
    {
        $this->expectOutputRegex("#Veuillez saisir vos identifiants de connexion#");
        $this->connexionControler->adminAction();
    }

    public function testOublieIdentifiant()
    {
        $this->expectOutputRegex("##");
        $this->connexionControler->oublieIdentifiantAction();
    }

    public function testChangementMdpAction()
    {
        $this->getObjectInstancier()->setInstance('password_min_entropy', 0);
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Exit called with code 0");
        $this->expectOutputString("Le lien du mail a expiré. Veuillez recommencer la procédure");
        $this->connexionControler->changementMdpAction();
    }

    public function testChangementNoDroitAction()
    {
        $this->expectOutputRegex("##");
        $this->connexionControler->noDroitAction();
    }

    /**
     * @throws NotFoundException
     */
    public function testCasErrorAction()
    {
        $this->expectOutputRegex("#Erreur lors de la connexion au serveur distant#");
        $this->connexionControler->externalErrorAction();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function testLogoutAction()
    {
        $this->expectException(LastMessageException::class);
        $this->connexionControler->logoutAction();
    }

    public function testSessionLogout()
    {
        $this->assertTrue($this->getObjectInstancier()->getInstance(Authentification::class)->isConnected());
        $this->connexionControler->sessionLogoutAction();
        $this->assertFalse($this->getObjectInstancier()->getInstance(Authentification::class)->isConnected());
    }

    /**
     * @throws Exception
     */
    public function testLogoutRemovesCSRFToken(): void
    {
        $csrfToken = $this->getObjectInstancier()->getInstance(CSRFToken::class);
        $_SESSION = [];
        $csrfToken->setSession($_SESSION);
        // Ensure token is generated
        $csrfToken->getCSRFToken();
        $this->assertArrayHasKey(CSRFToken::TOKEN_NAME, $_SESSION);

        try {
            $this->connexionControler->logoutAction();
        } catch (LastMessageException $e) { // Expect redirection
        }

        $this->assertArrayNotHasKey(CSRFToken::TOKEN_NAME, $_SESSION);
    }

    private function mockLoginAttemptLimit(): void
    {
        $loginAttemptLimit = $this->createMock(LoginAttemptLimit::class);
        $loginAttemptLimit
            ->method('getRateLimit')
            ->willReturn(new RateLimit(5, new DateTimeImmutable(), true, 5));
        $this->getObjectInstancier()->setInstance(LoginAttemptLimit::class, $loginAttemptLimit);
    }

    public function testDoConnexionAction(): void
    {
        $this->mockLoginAttemptLimit();
        $authentification = $this->getObjectInstancier()->getInstance(Authentification::class);
        $authentification->deconnexion();
        $this->setPostInfo(['login' => 'admin', 'password' => 'admin', 'request_uri' => '/Document/index']);

        $this->expectException(LastMessageException::class);
        $this->expectExceptionMessage('/Document/index');
        try {
            $this->connexionControler->doConnexionAction();
        } finally {
            self::assertSame(self::ID_U_ADMIN, $authentification->getId());
        }
    }

    public function testDoConnexionWrongPassword(): void
    {
        $this->mockLoginAttemptLimit();
        $this->getObjectInstancier()->getInstance(Authentification::class)->deconnexion();
        $this->setPostInfo(['login' => 'admin', 'password' => 'wrong']);

        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage('Identifiant ou mot de passe incorrect.');
        $this->connexionControler->doConnexionAction();
    }

    public function testDoConnexionLdapUnavailable(): void
    {
        $this->mockLoginAttemptLimit();
        $ldapVerification = $this->createMock(LDAPVerification::class);
        $ldapVerification->method('verifLDAP')->willThrowException(new UnrecoverableException('LDAP indisponible'));
        $connecteurFactory = $this->createMock(ConnecteurFactory::class);
        $connecteurFactory
            ->method('getGlobalConnecteur')
            ->willReturnCallback(
                static fn(string $type) => $type === LDAPVerification::CONNECTEUR_TYPE_ID ? $ldapVerification : false
            );
        $this->getObjectInstancier()->setInstance(ConnecteurFactory::class, $connecteurFactory);
        $this->setPostInfo(['login' => 'eric', 'password' => 'password']);

        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage('LDAP indisponible');
        $this->connexionControler->doConnexionAction();
    }

    public function testAutoConnectWithoutCertificate(): void
    {
        $this->expectException(LastMessageException::class);
        $this->expectExceptionMessage('/Connexion/index');
        $this->connexionControler->autoConnectAction();
    }

    public function testDoOublieIdentifiantAction(): void
    {
        $this->setMailerTransportForTesting();
        $this->setPostInfo(['login' => 'admin']);

        $this->expectException(LastMessageException::class);
        $this->expectExceptionMessage('Un email vous a été envoyé avec la suite de la procédure');
        try {
            $this->connexionControler->doOublieIdentifiantAction();
        } finally {
            $this->assertMessageContainsString('mail_verif=3D');
        }
    }

    public function testOublieIdentifiantUnknownLogin(): void
    {
        $this->setPostInfo(['login' => 'unknown']);

        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("Aucun compte n'a été trouvé avec ces informations");
        $this->connexionControler->doOublieIdentifiantAction();
    }
}
