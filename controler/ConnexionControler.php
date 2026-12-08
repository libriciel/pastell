<?php

use Pastell\Service\LoginPageConfigurationService;
use Pastell\Service\PasswordEntropy;
use Pastell\Service\Utilisateur\ExternalAuthenticationService;
use Pastell\Service\Utilisateur\PasswordResetMailService;
use Pastell\Service\Utilisateur\PasswordResetService;
use Pastell\Service\Utilisateur\UserCertificateService;
use Pastell\Service\Utilisateur\UserInfoService;
use Pastell\Service\Utilisateur\UserLoginService;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

class ConnexionControler extends PastellControler
{
    private const CHANGE_PASSWORD_TOKEN_TTL_IN_SECONDS = 1800;
    public const OIDC_URI_REDIRECT_SESSION = 'oidcUriRedirect';

    public function _beforeAction()
    {
    }

    /**
     * @return bool|never
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function verifConnected()
    {
        if ($this->getAuthentification()->isConnected()) {
            return true;
        }
        try {
            $authenticationConnecteur = $this->getInstance(ExternalAuthenticationService::class)
                ->getAuthenticationConnecteur();
            if ($authenticationConnecteur !== null) {
                $this->loginWithExternalSystem($authenticationConnecteur);
            }
        } catch (Exception) {
            /* The user is redirected to the login page */
        }
        if (!$this->getAuthentification()->isConnected()) {
            $this->redirect('/Connexion/connexion');
        }
        return false;
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function externalAuthenticationAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_ce = $recuperateur->getInt('id_ce');
        /** @var AuthenticationConnecteur $authenticationConnecteur */
        $authenticationConnecteur = $this->getConnecteurFactory()->getConnecteurById($id_ce);
        $redirectUri = "/Connexion/externalAuthentication?id_ce=$id_ce";
        $login = $authenticationConnecteur->testAuthenticate($this->getSiteBase() . $redirectUri);
        $this->setLastMessage("Authentification avec le login : $login");
        $this->redirect("/Connecteur/edition?id_ce=$id_ce");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws JsonException
     */
    public function externalOIDCInfoAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_ce = $recuperateur->getInt('id_ce');
        /** @var OidcAuthentication $authenticationConnecteur */
        $authenticationConnecteur = $this->getConnecteurFactory()->getConnecteurById($id_ce);
        $info = $authenticationConnecteur->getConnectedUserInfo(
            $this->getSiteBase() . "/Connexion/externalOIDCInfo?id_ce=$id_ce"
        );
        $this->setLastMessage(
            "Propriété de l'utilisateur connecté : <pre>" .
            json_encode($info, JSON_THROW_ON_ERROR + JSON_PRETTY_PRINT) .
            '</pre>'
        );
        $this->redirect("/Connecteur/edition?id_ce=$id_ce");
    }

    /**
     * @deprecated 4.1.27 Use ExternalAuthenticationService::authenticate() instead
     * @throws UnauthorizedException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function apiExternalConnexion(
        ?AuthenticationConnecteur $authenticationConnecteur = null,
        bool $redirect = true
    ) {
        $externalAuthenticationService = $this->getInstance(ExternalAuthenticationService::class);
        $authenticationConnecteur ??= $externalAuthenticationService->getAuthenticationConnecteur();
        if ($authenticationConnecteur === null) {
            return false;
        }
        return $externalAuthenticationService->authenticate(
            $authenticationConnecteur,
            $redirect ? $this->getExternalAuthenticationRedirectUrl() : false
        );
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    private function externalConnexion(AuthenticationConnecteur $authenticationConnecteur): void
    {
        try {
            $this->loginWithExternalSystem($authenticationConnecteur);
        } catch (Exception $e) {
            $this->setLastError($e->getMessage());
            $this->redirect('/Connexion/externalError');
        }
    }

    /**
     * @throws UnauthorizedException
     * @throws UnrecoverableException
     * @throws NotFoundException
     * @throws Exception
     */
    private function loginWithExternalSystem(AuthenticationConnecteur $authenticationConnecteur): void
    {
        $id_u = $this->getInstance(ExternalAuthenticationService::class)->authenticate(
            $authenticationConnecteur,
            $this->getExternalAuthenticationRedirectUrl()
        );
        $this->getInstance(UserLoginService::class)->loginWithExternalSystem(
            $id_u,
            $authenticationConnecteur->getExternalSystemName(),
            $this->getRemoteAddress()
        );
    }

    private function getExternalAuthenticationRedirectUrl(): string
    {
        $request_uri = (string)$this->getGetInfo()->get('request_uri');
        if (!isset($_SESSION[self::OIDC_URI_REDIRECT_SESSION])) {
            $_SESSION[self::OIDC_URI_REDIRECT_SESSION] = $request_uri;
        }
        return \sprintf(
            '%s/%s?request_uri=%s',
            $this->getSiteBase(),
            $this->getGetInfo()->get('page_request'),
            urlencode($request_uri)
        );
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function adminAction(): void
    {
        $this->setViewParameter('message_connexion', false);

        $this->setViewParameter(
            'login_page_configuration',
            $this->getInstance(LoginPageConfigurationService::class)->getConfiguration()
        );
        $this->setViewParameter('page', 'connexion');
        $this->setViewParameter('page_title', 'Connexion');
        $this->setViewParameter('request_uri', $this->getGetInfo()->get('request_uri'));
        $this->render('connexion/index.html.twig');
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function connexionAction(): void
    {
        $request_uri = $this->getGetInfo()->get('request_uri');

        $authenticationConnecteur = $this->getInstance(ExternalAuthenticationService::class)
            ->getAuthenticationConnecteur();
        if ($authenticationConnecteur !== null) {
            $this->externalConnexion($authenticationConnecteur);
            $this->setLastError('');
            $this->redirect($request_uri);
        }

        $login = $this->getInstance(UserCertificateService::class)->getLoginFromClientCertificate();
        if ($login !== null) {
            $this->setViewParameter('login', $login);
        }
        $this->setViewParameter(
            'login_page_configuration',
            $this->getInstance(LoginPageConfigurationService::class)->getConfiguration()
        );
        $this->setViewParameter('page', 'connexion');
        $this->setViewParameter('page_title', 'Connexion');
        $this->setViewParameter('request_uri', $request_uri);
        $this->getLastError()->setCssClass('alert-connexion');
        $this->render('connexion/index.html.twig');
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function oidcAction(): void
    {
        $authenticationConnecteur = $this->getInstance(ExternalAuthenticationService::class)
            ->getAuthenticationConnecteur();
        if ($authenticationConnecteur !== null) {
            $this->externalConnexion($authenticationConnecteur);
            $this->setLastError('');
            $redirect = '/';
            if (isset($_SESSION[self::OIDC_URI_REDIRECT_SESSION])) {
                $redirect = $_SESSION[self::OIDC_URI_REDIRECT_SESSION];
                unset($_SESSION[self::OIDC_URI_REDIRECT_SESSION]);
            }
            $this->redirect($redirect);
        }
        $this->connexionAction();
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function oublieIdentifiantAction(): void
    {
        $config = false;
        try {
            $config = $this->getConnecteurFactory()->getGlobalConnecteurConfig('message-oublie-identifiant');
        } catch (Exception) {
            /* Nothing to do */
        }

        $this->setViewParameter('config', $config);
        $this->setViewParameter(
            'login_page_configuration',
            $this->getInstance(LoginPageConfigurationService::class)->getConfiguration()
        );
        $this->setViewParameter('page', 'oublie_identifiant');
        $this->setViewParameter('page_title', 'Oubli des identifiants');
        $this->render('connexion/password_reset.html.twig');
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function changementMdpAction(): void
    {
        $mail_verif_password = (string)$this->getGetInfo()->get('mail_verif');

        $this->getUserIdFromTokenOrExit($mail_verif_password);

        $this->setViewParameter(
            'password_min_entropy',
            $this->getInstance(PasswordEntropy::class)->getEntropyForDisplay()
        );
        $this->setViewParameter(
            'login_page_configuration',
            $this->getInstance(LoginPageConfigurationService::class)->getConfiguration()
        );
        $this->setViewParameter('mail_verif_password', $mail_verif_password);
        $this->setViewParameter('page', 'oublie_identifiant');
        $this->setViewParameter('page_title', 'Oubli des identifiants');
        $this->render('connexion/password_update.html.twig');
    }

    public function noDroitAction()
    {
        $this->setViewParameter('page_title', 'Pas de droit');
        $this->setViewParameter('template_milieu', 'ConnexionNoDroit');
        $this->renderDefault();
    }

    /**
     * @throws NotFoundException
     */
    public function externalErrorAction()
    {
        $authenticationConnecteur = $this->getInstance(ExternalAuthenticationService::class)
            ->getAuthenticationConnecteur();

        $this->setViewParameter(
            'externalSystem',
            $authenticationConnecteur?->getExternalSystemName() ?? "système d'authentification inconnu"
        );
        $this->setViewParameter('page_title', "Erreur lors de l'authentification");
        $this->setViewParameter('template_milieu', 'ExternalError');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function logoutAction()
    {
        $this->getAuthentification()->deconnexion();
        $this->getInstance(CSRFToken::class)->deleteToken();

        $authenticationConnecteur = $this->getInstance(ExternalAuthenticationService::class)
            ->getAuthenticationConnecteur();
        $authenticationConnecteur?->logout($authenticationConnecteur->getLogoutRedirectUrl());

        $this->redirect('/Connexion/connexion');
    }

    public function sessionLogoutAction()
    {
        $this->getAuthentification()->deconnexion();
        $this->getInstance(CSRFToken::class)->deleteToken();
    }

    /**
     * @deprecated 4.1.27 Use UserLoginService::checkCredentials() and UserLoginService::login() instead
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function connexionActionRedirect($redirect_fail)
    {
        $recuperateur = $this->getPostInfo();
        return $this->loginWithPassword(
            (string)$recuperateur->get('login'),
            (string)$recuperateur->get('password'),
            (string)$redirect_fail
        );
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function doConnexionAction()
    {
        $recuperateur = $this->getPostInfo();
        $login = (string)$recuperateur->get('login');
        $password = (string)$recuperateur->get('password');
        $request_uri = (string)$recuperateur->get('request_uri');

        $this->loginWithPassword($login, $password, 'Connexion/connexion');
        $this->redirect(urldecode($request_uri));
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function autoConnectAction()
    {
        $id_u = $this->getInstance(UserCertificateService::class)->getIdFromClientCertificate();
        if ($id_u === null) {
            $this->redirect('/Connexion/index');
        }

        $this->getInstance(UserLoginService::class)->loginWithCertificate($id_u, $this->getRemoteAddress());
        $this->redirect();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    private function loginWithPassword(string $login, string $password, string $redirect_fail): int
    {
        $userLoginService = $this->getInstance(UserLoginService::class);
        try {
            $id_u = $userLoginService->checkCredentials($login, $password);
        } catch (UnauthorizedException | UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect($redirect_fail);
        }
        $userLoginService->login($id_u, $this->getRemoteAddress());
        return $id_u;
    }

    /**
     * @throws Exception
     */
    private function getUserIdFromTokenOrExit(string $mail_verif_password): int
    {
        $id_u = $this->getInstance(UserInfoService::class)->getIdByPasswordResetToken(
            $mail_verif_password,
            self::CHANGE_PASSWORD_TOKEN_TTL_IN_SECONDS
        );
        if ($id_u === null) {
            /* Note : on ne peut pas mettre de message d'erreur personnalisé pour le moment */
            echo 'Le lien du mail a expiré. Veuillez recommencer la procédure';
            exit_wrapper();
        }
        return $id_u;
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws Exception
     */
    public function doModifPasswordAction()
    {
        $recuperateur = $this->getPostInfo();
        $mail_verif_password = (string)$recuperateur->get('mail_verif_password');
        $password = (string)$recuperateur->get('password');
        $password2 = (string)$recuperateur->get('password2');

        $id_u = $this->getUserIdFromTokenOrExit($mail_verif_password);

        /* Cf issue #1002 le composant graphique Libriciel n'intègre pas encore de message d'erreur personnalisé.*/
        /* Cf également MR #883 */
        if (!$password) {
            /* Note : on ne peut pas mettre de message d'erreur personnalisé pour le moment */
            $this->setLastError('Le mot de passe est obligatoire');
            $this->redirect("/Connexion/changementMdp?mail_verif=$mail_verif_password");
        }
        if ($password !== $password2) {
            /* Note : on ne peut pas mettre de message d'erreur personnalisé pour le moment */
            $this->setLastError('Les mots de passe ne correspondent pas');
            $this->redirect("/Connexion/changementMdp?mail_verif=$mail_verif_password");
        }

        if (!$this->getInstance(PasswordEntropy::class)->isPasswordStrongEnough($password)) {
            /* Note : on ne peut pas mettre de message d'erreur personnalisé pour le moment */
            $this->setLastError(
                "Le mot de passe n'a pas été changé car le nouveau mot de passe n'est pas assez fort. " .
                "Essayez de l'allonger ou de mettre des caractères de différents types. " .
                'La barre de vérification doit être entièrement remplie.'
            );
            $this->redirect("/Connexion/changementMdp?mail_verif=$mail_verif_password");
        }

        $this->getInstance(PasswordResetService::class)->changePassword($id_u, $password);

        /* Note : on ne peut pas mettre de message personnalisé pour le moment */
        $this->setLastMessage('Votre mot de passe a été modifié');
        $this->redirect('/Connexion/index');
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws TransportExceptionInterface
     * @throws Exception
     */
    public function doOublieIdentifiantAction()
    {
        $login = (string)$this->getPostInfo()->get('login');

        $id_u = $this->getInstance(UserInfoService::class)->getIdByLoginOrEmail($login);
        if ($id_u === null) {
            $this->setLastError("Aucun compte n'a été trouvé avec ces informations");
            $this->redirect('/Connexion/oublieIdentifiant');
        }

        $this->getInstance(PasswordResetMailService::class)->sendResetMail($id_u);

        $this->setLastMessage('Un email vous a été envoyé avec la suite de la procédure');
        $this->redirect('/Connexion/oublieIdentifiant');
    }

    public function indexAction(): void
    {
        $this->connexionAction();
    }

    private function getRemoteAddress(): string
    {
        return (string)$this->getServerInfo('REMOTE_ADDR');
    }
}
