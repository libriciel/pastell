<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use Pastell\Service\PasswordEntropy;
use UnrecoverableException;
use UtilisateurSQL;

final class UserPasswordService
{
    public function __construct(
        private readonly UtilisateurSQL $utilisateurSQL,
        private readonly PasswordEntropy $passwordEntropy,
    ) {
    }

    /**
     * @throws UnrecoverableException
     */
    public function changePassword(int $id_u, string $old_password, string $new_password): void
    {
        if (!$this->verifyPassword($id_u, $old_password)) {
            throw new UnrecoverableException('Votre ancien mot de passe est incorrecte');
        }
        if (!$this->passwordEntropy->isPasswordStrongEnough($new_password)) {
            throw new UnrecoverableException(
                "Le mot de passe n'a pas été changé car le nouveau mot de passe n'est pas assez fort.<br/>" .
                "Essayez de l'allonger ou de mettre des caractères de différents types. " .
                'La barre de vérification doit être entièrement remplie'
            );
        }
        $this->setPassword($id_u, $new_password);
    }

    public function setPassword(int $id_u, string $password): void
    {
        $this->utilisateurSQL->updatePasswordHash($id_u, password_hash($password, PASSWORD_DEFAULT));
    }

    public function verifyPassword(int $id_u, string $password): bool
    {
        $user_info = $this->utilisateurSQL->getInfo($id_u);
        if (!$user_info || $user_info['password'] === null) {
            return false;
        }
        return password_verify($password, $user_info['password']);
    }
}
