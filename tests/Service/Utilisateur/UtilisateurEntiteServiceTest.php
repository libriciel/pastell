<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use ConflictException;
use Exception;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Entite\EntiteDeletionService;
use Pastell\Service\Entite\EntityCreationService;
use Pastell\Service\Entite\EntityType;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Utilisateur\UserCreationService;
use Pastell\Service\Utilisateur\UtilisateurRoleService;
use Pastell\Service\Utilisateur\UtilisateurEntiteService;
use PastellTestCase;
use UnrecoverableException;

class UtilisateurEntiteServiceTest extends PastellTestCase
{
    private UtilisateurEntiteService $service;
    private UtilisateurRoleService $roleService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->getObjectInstancier()->getInstance(UtilisateurEntiteService::class);
        $this->roleService = $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class);
    }

    public function testGetArbreFille(): void
    {
        $entity = $this->getObjectInstancier()->getInstance(EntityCreationService::class);
        $parent = $entity->create('Parent', '000000000');
        $child = $entity->create('Child', '000000000', EntityType::COLLECTIVITE->value, $parent);

        $id_u = $this->getObjectInstancier()->getInstance(UserCreationService::class)
            ->create('login', 'email@example.org', 'firstname', 'lastname');
        $this->roleService->addRole($id_u, 'admin', $parent);

        $arbre = $this->service->getArbreFille(
            $id_u,
            DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE)
        );

        static::assertSame(
            [
                ['id_e' => $parent, 'denomination' => 'Parent', 'profondeur' => 0],
                ['id_e' => $child, 'denomination' => 'Child', 'profondeur' => 1],
            ],
            $arbre
        );
    }

    public function testArbreFilleWithRacine(): void
    {
        $id_u = $this->getObjectInstancier()->getInstance(UserCreationService::class)
            ->create('login', 'email@example.org', 'firstname', 'lastname');
        $this->roleService->addRole($id_u, 'admin', RootEntity::ID_E);

        $arbre = $this->service->getArbreFilleWithRacine(
            $id_u,
            DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE)
        );

        static::assertSame(RootEntity::ID_E, $arbre[0]['id_e']);
        static::assertSame(RootEntity::DENOMINATION, $arbre[0]['denomination']);
    }

    public function testGetChildrenWithPermission(): void
    {
        $entity = $this->getObjectInstancier()->getInstance(EntityCreationService::class);
        $parent = $entity->create('Parent', '000000000');
        $child = $entity->create('Child', '000000000', EntityType::COLLECTIVITE->value, $parent);

        $id_u = $this->getObjectInstancier()->getInstance(UserCreationService::class)
            ->create('login', 'email@example.org', 'firstname', 'lastname');
        $this->roleService->addRole($id_u, 'admin', $parent);
        $this->roleService->addRole($id_u, 'admin', $child);

        $children = $this->service->getChildrenWithAnyDroit($parent, $id_u);

        static::assertCount(1, $children);
        static::assertSame($child, $children[0]['id_e']);
    }

    public function testHasSeveralEntities(): void
    {
        $droit = DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE);
        $id_u = $this->getObjectInstancier()->getInstance(UserCreationService::class)
            ->create('login', 'email@example.invalid', 'firstname', 'lastname');

        $this->roleService->addRole($id_u, 'admin', self::ID_E_COL);
        static::assertFalse($this->service->hasSeveralEntities($id_u, $droit));

        $this->roleService->addRole($id_u, 'admin', self::ID_E_SERVICE);
        static::assertTrue($this->service->hasSeveralEntities($id_u, $droit));
    }

    public function testHasRootAccess(): void
    {
        $droit = DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE);
        $id_u = $this->getObjectInstancier()->getInstance(UserCreationService::class)
            ->create('login', 'email@example.invalid', 'firstname', 'lastname');
        $this->roleService->addRole($id_u, 'admin', self::ID_E_COL);

        static::assertFalse($this->service->hasRootAccess($id_u, $droit));
        static::assertTrue($this->service->hasRootAccess(self::ID_U_ADMIN, $droit));
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     * @throws Exception
     */
    public function testOrphanRoleIsNotRoot(): void
    {
        $droit = DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE);
        $id_u = $this->createUserWithOrphanRole();

        static::assertFalse($this->service->hasRootAccess($id_u, $droit));
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     * @throws Exception
     */
    public function testOrphanRoleIsIgnored(): void
    {
        $droit = DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE);
        $id_u = $this->createUserWithOrphanRole();

        $entity_list = $this->service->getEntiteWithDenomination($id_u, $droit);
        static::assertCount(1, $entity_list);
        static::assertSame(self::ID_E_COL, (int)$entity_list[0]['id_e']);
        static::assertFalse($this->service->hasSeveralEntities($id_u, $droit));
    }

    public function testRootRoleIsKept(): void
    {
        $entity_list = $this->service->getEntiteWithDenomination(
            self::ID_U_ADMIN,
            DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE)
        );

        static::assertContains(null, array_column($entity_list, 'id_e'));
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     * @throws Exception
     */
    private function createUserWithOrphanRole(): int
    {
        $id_e = $this->getObjectInstancier()->getInstance(EntityCreationService::class)
            ->create('Deleted', '000000000');
        $id_u = $this->getObjectInstancier()->getInstance(UserCreationService::class)
            ->create('login', 'email@example.invalid', 'firstname', 'lastname', self::ID_E_COL);
        $this->roleService->addRole($id_u, 'admin', self::ID_E_COL);
        $this->roleService->addRole($id_u, 'admin', $id_e);
        $this->getObjectInstancier()->getInstance(EntiteDeletionService::class)->deleteEmptyEntity($id_e);
        return $id_u;
    }

    public function testHasSeveralEntitiesOnRoot(): void
    {
        static::assertTrue(
            $this->service->hasSeveralEntities(
                self::ID_U_ADMIN,
                DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE)
            )
        );
    }
}
