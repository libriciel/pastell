<?php

/** @deprecated Since 4.1.4, Use app:user:refresh-role-admin command instead */

use Pastell\Service\Utilisateur\AdminUserService;

/**
 * @var ObjectInstancier $objectInstancier
 */

//Construit ou recrée le role admin. Fixe les droits sur les entités
require_once __DIR__ . '/../init.php';

$objectInstancier->getInstance(AdminUserService::class)->refreshAdminRole();
