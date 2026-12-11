<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Utilisateur\UtilisateurListService;
use PastellTestCase;

class UtilisateurListServiceTest extends PastellTestCase
{
    public function testGetAllWithRoles(): void
    {
        $all = $this->getObjectInstancier()->getInstance(UtilisateurListService::class)->getAllWithRoles(0);
        static::assertNotEmpty($all);
        static::assertArrayHasKey('libelle', $all[0]['all_role'][0]);
    }

    public function testGetAllWithSearch(): void
    {
        static::assertSame(
            [],
            $this->getObjectInstancier()->getInstance(UtilisateurListService::class)
                ->getAllWithRoles(0, true, '', 'inexistant')
        );
    }

    public function testCountByEntite(): void
    {
        $utilisateurListService = $this->getObjectInstancier()->getInstance(UtilisateurListService::class);
        self::assertSame(
            count($utilisateurListService->getAllWithRoles(self::ID_E_COL, false, '', '', 0, null)),
            $utilisateurListService->countByEntite(self::ID_E_COL)
        );
        self::assertSame(0, $utilisateurListService->countByEntite(self::ID_E_COL, false, '', 'unknown'));
    }

    public function testGetAllWithAncestors(): void
    {
        $user_list = $this->getObjectInstancier()->getInstance(UtilisateurListService::class)
            ->getAllWithRolesAndAncestors(0);
        static::assertSame([RootEntity::DENOMINATION], $user_list[0]['all_role'][0]['ancetre']);
    }

    public function testGetAllByBaseEntite(): void
    {
        self::assertEqualsCanonicalizing(
            [1, 2],
            array_column(
                $this->getObjectInstancier()->getInstance(UtilisateurListService::class)->getAllByBaseEntite(0),
                'id_u'
            )
        );
    }
}
