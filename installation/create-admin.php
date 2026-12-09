<?php

/** @deprecated Since 4.1.4, Use app:user:refresh-role-admin and app:user:create-admin-user command instead */

//Crée un admin (crée aussi le rôle admin et fixe les droits si il n'existe pas

use Pastell\Service\TokenGenerator;
use Pastell\Service\Utilisateur\AdminUserService;

require_once __DIR__ . '/../init.php';

$login = get_argv(1);
$email = get_argv(2);

$adminUserService = ObjectInstancierFactory::getObjetInstancier()->getInstance(AdminUserService::class);
$password = (new TokenGenerator())->generate();

try {
    $adminUserService->create($login, $email, $password);
} catch (Exception $exception) {
    echo $exception->getMessage() . "\n";
    echo "Usage : {$argv[0]} login email\n";
    exit(1);
}

echo "Administrateur $login créé avec succès\n";
echo "Mot de passe : $password\n";
