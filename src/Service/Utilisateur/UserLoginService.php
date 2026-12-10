<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use Authentification;
use ConnecteurFactory;
use JournalEventType;
use LDAPVerification;
use NotFoundException;
use Pastell\Service\Journal\JournalEntryService;
use Pastell\Service\LoginAttemptLimit;
use UnauthorizedException;
use UnrecoverableException;

final class UserLoginService
{
    public const ADMIN_LOGIN = 'admin';

    public function __construct(
        private readonly ConnecteurFactory $connecteurFactory,
        private readonly ExternalAuthenticationService $externalAuthenticationService,
        private readonly UserInfoService $userInfoService,
        private readonly UserPasswordService $userPasswordService,
        private readonly UserCertificateService $userCertificateService,
        private readonly LoginAttemptLimit $loginAttemptLimit,
        private readonly JournalEntryService $journalEntryService,
        private readonly Authentification $authentification,
    ) {
    }

    /**
     * @throws UnauthorizedException
     * @throws UnrecoverableException
     */
    public function checkCredentials(string $login, string $password): int
    {
        $authenticationConnecteur = $this->externalAuthenticationService->getAuthenticationConnecteur();
        if ($authenticationConnecteur !== null && $login !== self::ADMIN_LOGIN) {
            throw new UnauthorizedException(
                \sprintf(
                    "Veuillez utiliser le serveur %s pour l'authentification",
                    $authenticationConnecteur->getExternalSystemName()
                )
            );
        }

        $id_u = $this->userInfoService->getIdFromLogin($login);
        if ($id_u === null) {
            throw new UnauthorizedException('Identifiant ou mot de passe incorrect.');
        }
        if ($this->loginAttemptLimit->getRateLimit($login)->getRemainingTokens() <= 0) {
            throw new UnauthorizedException('Trop de tentatives de connexion, veuillez réessayer plus tard.');
        }

        $this->checkPassword($id_u, $login, $password);
        $this->loginAttemptLimit->resetLoginAttempt($login);

        if (!$this->userCertificateService->isLoginAllowed($id_u)) {
            throw new UnauthorizedException('Vous devez avoir un certificat valide pour ce compte');
        }
        return $id_u;
    }

    /**
     * @throws NotFoundException
     */
    public function login(int $id_u, string $remote_address): void
    {
        $user_info = $this->getUserInfo($id_u);
        $this->openSession(
            $user_info,
            \sprintf("%s s'est connecté depuis l'adresse %s", $this->getFullName($user_info), $remote_address)
        );
    }

    /**
     * @throws NotFoundException
     */
    public function loginWithExternalSystem(int $id_u, string $external_system, string $remote_address): void
    {
        $user_info = $this->getUserInfo($id_u);
        $this->openSession(
            $user_info,
            \sprintf(
                "%s s'est connecté via %s depuis l'adresse %s",
                $this->getFullName($user_info),
                $external_system,
                $remote_address
            )
        );
    }

    /**
     * @throws NotFoundException
     */
    public function loginWithCertificate(int $id_u, string $remote_address): void
    {
        $user_info = $this->getUserInfo($id_u);
        $this->openSession(
            $user_info,
            \sprintf(
                "%s s'est connecté automatiquement depuis l'adresse %s",
                $this->getFullName($user_info),
                $remote_address
            )
        );
    }

    /**
     * @throws UnauthorizedException
     * @throws UnrecoverableException
     */
    private function checkPassword(int $id_u, string $login, string $password): void
    {
        $verificationConnecteur = $this->connecteurFactory->getGlobalConnecteur(LDAPVerification::CONNECTEUR_TYPE_ID);
        if ($verificationConnecteur instanceof LDAPVerification && $login !== self::ADMIN_LOGIN) {
            if (!$verificationConnecteur->verifLDAP($login)) {
                $this->loginAttemptLimit->consumeLoginAttempt($login);
                throw new UnauthorizedException(
                    "Vous ne pouvez pas vous connecter car vous êtes inconnu sur l'annuaire LDAP"
                );
            }
            if (!$verificationConnecteur->verifLogin($login, $password)) {
                $this->loginAttemptLimit->consumeLoginAttempt($login);
                throw new UnauthorizedException('Identifiant ou mot de passe incorrect. (LDAP)');
            }
            return;
        }
        if (!$this->userPasswordService->verifyPassword($id_u, $password)) {
            $this->loginAttemptLimit->consumeLoginAttempt($login);
            throw new UnauthorizedException('Identifiant ou mot de passe incorrect.');
        }
    }

    /**
     * @throws NotFoundException
     */
    private function getUserInfo(int $id_u): array
    {
        return $this->userInfoService->getInfo($id_u)
            ?? throw new NotFoundException("L'utilisateur $id_u n'existe pas");
    }

    private function getFullName(array $user_info): string
    {
        return $user_info['prenom'] . ' ' . $user_info['nom'];
    }

    private function openSession(array $user_info, string $journal_message): void
    {
        $id_u = (int)$user_info['id_u'];
        $this->journalEntryService->setId($id_u);
        $this->journalEntryService->add(
            JournalEventType::LOGIN,
            (int)$user_info['id_e'],
            JournalEntryService::NO_ID_D,
            'Connecté',
            $journal_message
        );
        $this->authentification->connexion($user_info['login'], $id_u);
    }
}
