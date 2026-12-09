<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Utilisateur\UserCreationService;
use Pastell\Service\Utilisateur\UtilisateurExportService;
use Pastell\Service\Utilisateur\UtilisateurRoleService;
use PastellTestCase;

final class UtilisateurExportServiceTest extends PastellTestCase
{
    public function testGetCsvLines(): void
    {
        $id_u = $this->getObjectInstancier()->getInstance(UserCreationService::class)
            ->createAccount('other', 'other', 'other@example.invalid', 'other');
        $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)
            ->addRole($id_u, 'autre', RootEntity::ID_E);

        $csv_lines = $this->getObjectInstancier()->getInstance(UtilisateurExportService::class)
            ->getCsvLines(RootEntity::ID_E, true, '', 'other');

        self::assertSame(
            [
                ['id_u', 'login', 'prénom', 'nom', 'email', 'collectivité de base', 'id_e', 'rôles'],
                [$id_u, 'other', '', '', 'other@example.invalid', RootEntity::DENOMINATION, 0, 'autre rôle - Entité racine'],
            ],
            $csv_lines
        );
    }
}
