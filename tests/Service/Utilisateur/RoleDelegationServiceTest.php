<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use ForbiddenException;
use NotFoundException;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Utilisateur\RoleDelegationService;
use Pastell\Service\Utilisateur\UtilisateurRoleService;
use PastellTestCase;
use RoleSQL;

class RoleDelegationServiceTest extends PastellTestCase
{
    private const ADMIN_USER_ID = 1;

    private RoleDelegationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->getObjectInstancier()->getInstance(RoleDelegationService::class);
    }

    public function testGetAuthorizedRoleToDelegate(): void
    {
        $roles = $this->service->getAuthorizedRoleToDelegate(self::ADMIN_USER_ID);
        static::assertSame('admin', $roles[0]['role']);
    }

    public function testAdminCanDelegate(): void
    {
        static::assertTrue(
            $this->service->canDelegateRole(self::ADMIN_USER_ID, 'admin', RootEntity::ID_E)
        );
    }

    public function testCannotDelegateWithoutDroit(): void
    {
        $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)->removeAllRoles(2);

        static::assertFalse(
            $this->service->canDelegateRole(2, 'admin', RootEntity::ID_E)
        );
    }

    public function testDelegableRolesIncludesSubset(): void
    {
        $this->getObjectInstancier()->getInstance(RoleSQL::class)->insertDroit('autre', 'entite:lecture');

        $role_list = $this->service->getDelegableRoles(['entite:lecture', 'entite:edition']);

        self::assertContains(['role' => 'autre', 'libelle' => 'autre rôle'], $role_list);
        self::assertNotContains('admin', array_column($role_list, 'role'));
    }

    public function testDelegableRolesExcludesSuperset(): void
    {
        $roleSQL = $this->getObjectInstancier()->getInstance(RoleSQL::class);
        $roleSQL->insertDroit('autre', 'entite:lecture');
        $roleSQL->insertDroit('autre', 'entite:edition');

        $role_list = $this->service->getDelegableRoles(['entite:lecture']);

        self::assertNotContains('autre', array_column($role_list, 'role'));
    }

    public function testDelegableRolesOrder(): void
    {
        self::assertSame(
            [
                ['role' => 'autre', 'libelle' => 'autre rôle'],
                ['role' => 'utilisateur', 'libelle' => 'utilisateur sans rôle'],
            ],
            $this->service->getDelegableRoles([])
        );
    }

    public function testDelegateRole(): void
    {
        $this->service->delegateRole(self::ADMIN_USER_ID, 2, 'autre', self::ID_E_COL);

        static::assertTrue(
            $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)->hasRole(2, 'autre', self::ID_E_COL)
        );
    }

    public function testDelegateRoleWithoutDroit(): void
    {
        $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)->removeAllRoles(2);

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Vous ne pouvez pas attribuer le rôle admin');
        $this->service->delegateRole(2, self::ADMIN_USER_ID, 'admin', RootEntity::ID_E);
    }

    public function testDelegateRoleAlreadyGranted(): void
    {
        self::assertFalse(
            $this->service->delegateRole(self::ADMIN_USER_ID, self::ADMIN_USER_ID, 'admin', RootEntity::ID_E)
        );
    }

    public function testDelegateRoleUnknownUser(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("L'utilisateur n'existe pas : {id_u=42}");
        $this->service->delegateRole(self::ADMIN_USER_ID, 42, 'admin', RootEntity::ID_E);
    }

    public function testDelegateRoleUnknownRole(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("Le role spécifié n'existe pas {role=foo}");
        $this->service->delegateRole(self::ADMIN_USER_ID, 2, 'foo', RootEntity::ID_E);
    }

    public function testReplaceDelegatedRoles(): void
    {
        $this->service->replaceDelegatedRoles(self::ADMIN_USER_ID, 2, self::ID_E_COL, ['autre', 'utilisateur']);

        self::assertEqualsCanonicalizing(
            ['autre', 'utilisateur'],
            array_column(
                $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)->getRole(2),
                'role'
            )
        );
    }

    public function testReplaceRolesWithoutDroit(): void
    {
        $utilisateurRoleService = $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class);
        $utilisateurRoleService->removeAllRoles(2);

        try {
            $this->service->replaceDelegatedRoles(2, self::ADMIN_USER_ID, RootEntity::ID_E, ['utilisateur', 'admin']);
            self::fail('ForbiddenException expected');
        } catch (ForbiddenException) {
            self::assertFalse($utilisateurRoleService->hasRole(self::ADMIN_USER_ID, 'utilisateur', RootEntity::ID_E));
        }
    }

    public function testRevokeRole(): void
    {
        $this->service->revokeRole(2, 'admin', self::ID_E_COL);

        self::assertSame(
            [DroitService::AUCUN_DROIT],
            array_column(
                $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)->getRole(2),
                'role'
            )
        );
    }

    public function testRevokeAucunDroit(): void
    {
        $utilisateurRoleService = $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class);
        $utilisateurRoleService->addRole(2, DroitService::AUCUN_DROIT, RootEntity::ID_E);

        $this->service->revokeRole(2, DroitService::AUCUN_DROIT, RootEntity::ID_E);

        self::assertFalse($utilisateurRoleService->hasRole(2, DroitService::AUCUN_DROIT, RootEntity::ID_E));
    }

    public function testRevokeRoleUnknownRole(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("Le role spécifié n'existe pas {role=foo}");
        $this->service->revokeRole(2, 'foo', self::ID_E_COL);
    }

    public function testRevokeAllRoles(): void
    {
        $utilisateurRoleService = $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class);
        $utilisateurRoleService->addRole(2, 'autre', self::ID_E_COL);

        $this->service->revokeAllRolesForEntite(2, self::ID_E_COL);

        self::assertSame([DroitService::AUCUN_DROIT], array_column($utilisateurRoleService->getRole(2), 'role'));
    }

    public function testGetRolesUnknownUser(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("L'utilisateur n'existe pas : {id_u=42}");
        $this->service->getUserRoles(42);
    }
}
