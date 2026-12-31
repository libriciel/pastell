<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use Exception;
use NotFoundException;
use UtilisateurSQL;

final class UserInfoService
{
    public function __construct(
        private readonly UtilisateurSQL $utilisateurSQL,
    ) {
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function getUserFromData(array $data): array
    {
        if (!empty($data['id_u'])) {
            $id_u = $data['id_u'];
            $user_info = $this->utilisateurSQL->getInfo($id_u);
            if (!$user_info) {
                throw new NotFoundException("L'identifiant de l'utilisateur n'existe pas : {id_u=$id_u}");
            }
            return $user_info;
        }

        if (isset($data['login']) && is_scalar($data['login'])) {
            $login = (string)$data['login'];
            $user_info = $this->utilisateurSQL->getInfoByLogin($login);
            if (!$user_info) {
                throw new NotFoundException("Le login de l'utilisateur n'existe pas : {login=$login}");
            }
            return $user_info;
        }

        throw new Exception("Aucun paramètre permettant la recherche de l'utilisateur n'a été renseigné");
    }

    public function isEnabled(int $id_u): bool
    {
        return $this->utilisateurSQL->isEnabled($id_u);
    }

    public function getInfo(int $id_u): ?array
    {
        return $this->utilisateurSQL->getInfo($id_u) ?: null;
    }

    /**
     * @throws NotFoundException
     */
    public function getExistingInfo(int $id_u): array
    {
        return $this->getInfo($id_u)
            ?? throw new NotFoundException("L'utilisateur n'existe pas : {id_u=$id_u}");
    }

    public function getInfoByLogin(string $login): ?array
    {
        return $this->utilisateurSQL->getInfoByLogin($login) ?: null;
    }

    public function getIdFromLogin(string $login): ?int
    {
        $id_u = $this->utilisateurSQL->getIdFromLogin($login);
        return $id_u === false ? null : (int)$id_u;
    }

    public function getIdByLoginOrEmail(string $login_or_email): ?int
    {
        return $this->utilisateurSQL->getIdByLoginOrEmail($login_or_email);
    }

    public function getIdByPasswordResetToken(string $password_reset_token, int $token_ttl_in_seconds): ?int
    {
        return $this->utilisateurSQL->getIdByVerifPassword($password_reset_token, $token_ttl_in_seconds);
    }
}
