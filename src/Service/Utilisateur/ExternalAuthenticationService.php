<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use AuthenticationConnecteur;
use ConnecteurFactory;
use Exception;
use LDAPVerification;
use UnauthorizedException;
use UnrecoverableException;

final class ExternalAuthenticationService
{
    public function __construct(
        private readonly ConnecteurFactory $connecteurFactory,
        private readonly UserInfoService $userInfoService,
    ) {
    }

    public function getAuthenticationConnecteur(): ?AuthenticationConnecteur
    {
        $authenticationConnecteur = $this->connecteurFactory->getGlobalConnecteur(
            AuthenticationConnecteur::CONNECTEUR_TYPE_ID
        );
        return $authenticationConnecteur instanceof AuthenticationConnecteur ? $authenticationConnecteur : null;
    }

    /**
     * @throws UnauthorizedException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function authenticate(AuthenticationConnecteur $authenticationConnecteur, string|false $redirect_url): int
    {
        $login = $authenticationConnecteur->authenticate($redirect_url);
        $external_system = $authenticationConnecteur->getExternalSystemName();

        if (!$login) {
            throw new UnauthorizedException(
                \sprintf("Le serveur %s n'a pas donné de login", $external_system)
            );
        }
        $id_u = $this->userInfoService->getIdFromLogin((string)$login);
        if ($id_u === null) {
            throw new UnauthorizedException(
                \sprintf('Votre login %s est inconnu sur Pastell (%s)', $login, $external_system)
            );
        }

        $verificationConnecteur = $this->connecteurFactory->getGlobalConnecteur(LDAPVerification::CONNECTEUR_TYPE_ID);
        if ($verificationConnecteur instanceof LDAPVerification && !$verificationConnecteur->getEntry($login)) {
            throw new UnauthorizedException(
                "Vous ne pouvez pas vous connecter car vous êtes inconnu sur l'annuaire LDAP"
            );
        }
        return $id_u;
    }
}
