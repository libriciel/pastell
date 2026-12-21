<?php

use Pastell\Service\Droit\DroitService;
use Pastell\Service\Utilisateur\UtilisateurRoleService;

class UtilisateurRoleAPIControllerTest extends PastellTestCase
{
    public function testList(): void
    {
        $list = $this->getInternalAPI()->get('/utilisateur/1/role');
        self::assertSame('1', $list[0]['id_u']);
        self::assertSame('admin', $list[0]['role']);
        self::assertSame('0', $list[0]['id_e']);
    }

    public function testListOnlyRoleDroits(): void
    {
        $this->getObjectInstancier()->getInstance(RoleSQL::class)->insertDroit('autre', 'entite:lecture');
        $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)->addRole(2, 'autre', 1);

        $list = $this->getInternalAPI()->get('/utilisateur/2/role?id_e=1');

        $role_droit_list = array_column($list, 'droits', 'role');
        self::assertSame(['entite:lecture'], $role_droit_list['autre']);
        self::assertContains('actes-generique:lecture', $role_droit_list['admin']);
    }

    public function testAdd(): void
    {
        $this->getInternalAPI()->post('/utilisateur/1/role', ['id_e' => 0,'role' => 'utilisateur']);
        $list = $this->getInternalAPI()->get('/utilisateur/1/role');
        static::assertSame('utilisateur', $list[1]['role']);
    }

    public function testAddBadUtilisateur(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("L'utilisateur n'existe pas : {id_u=42}");
        $this->getInternalAPI()->post('/utilisateur/42/role', ['id_e' => 0,'role' => 'utilisateur']);
    }

    public function testAddBadRole(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("Le role spécifié n'existe pas {role=foo}");
        $this->getInternalAPI()->post('/utilisateur/1/role', ['id_e' => 0,'role' => 'foo']);
    }

    public function testAddAlreadyGranted(): void
    {
        $result = $this->getInternalAPI()->post('/utilisateur/1/role', ['id_e' => 0, 'role' => 'admin']);
        self::assertSame(['result' => 'ok'], $result);
        self::assertCount(1, $this->getInternalAPI()->get('/utilisateur/1/role'));
    }

    public function testListBadUtilisateur(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("L'utilisateur n'existe pas : {id_u=42}");
        $this->getInternalAPI()->get('/utilisateur/42/role');
    }

    public function testAddSeveral()
    {
        $this->expectOutputRegex("#ok#");
        $this->getV1("add-several-role-utilisateur.php?id_u=2&id_e=1&deleteRoles=true&role[]=utilisateur&role[]=autre");
        $list = $this->getInternalAPI()->get("utilisateur/2/role");
        $this->assertEqualsCanonicalizing(['utilisateur', 'autre'], array_column($list, 'role'));
    }

    public function testAddSeveralNoRole()
    {
        $this->expectOutputRegex('#\[#');
        $this->getV1("add-several-role-utilisateur.php?id_u=2&id_e=1");
    }

    public function testAddSeveralOneRole()
    {
        $this->expectOutputRegex("#ok#");
        $this->getV1("add-several-role-utilisateur.php?id_u=2&id_e=1&deleteRoles=true&role=autre");
        $list = $this->getInternalAPI()->get("utilisateur/2/role");
        $this->assertEquals('autre', $list[0]['role']);
    }


    public function testDelete(): void
    {
        $this->getInternalAPI()->delete('/utilisateur/2/role?id_e=1&role=admin');
        $list = $this->getInternalAPI()->get('/utilisateur/2/role');
        static::assertSame('aucun droit', $list[0]['role']);
    }

    public function testDeleteAllRoles(): void
    {
        $this->getInternalAPI()->post('/utilisateur/2/role', ['id_e' => 1, 'role' => 'autre']);
        $this->getInternalAPI()->delete('/utilisateur/2/role?id_e=1&role=ALL_ROLES');
        $list = $this->getInternalAPI()->get('/utilisateur/2/role');
        self::assertSame(['aucun droit'], array_column($list, 'role'));
    }

    public function testDeleteAucunDroit(): void
    {
        $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)
            ->addRole(2, DroitService::AUCUN_DROIT, 2);

        $this->getInternalAPI()->delete(
            '/utilisateur/2/role?id_e=2&role=' . rawurlencode(DroitService::AUCUN_DROIT)
        );

        self::assertSame(['admin' => '1'], $this->getEntityByRole(2));
    }

    public function testDeleteLastAucunDroit(): void
    {
        $this->getInternalAPI()->delete('/utilisateur/2/role?id_e=1&role=admin');

        $this->getInternalAPI()->delete(
            '/utilisateur/2/role?id_e=1&role=' . rawurlencode(DroitService::AUCUN_DROIT)
        );

        self::assertSame([DroitService::AUCUN_DROIT => '1'], $this->getEntityByRole(2));
    }

    public function testDeleteBadUtilisateur(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("L'utilisateur n'existe pas : {id_u=42}");
        $this->getInternalAPI()->delete('/utilisateur/42/role?id_e=1&role=admin');
    }

    public function testDeleteSeveral(): void
    {
        $this->expectOutputRegex('#ok#');
        $this->getV1('delete-several-roles-utilisateur.php?id_u=2&id_e=1&role[]=admin');
        $list = $this->getInternalAPI()->get('/utilisateur/2/role');
        static::assertSame('aucun droit', $list[0]['role']);
    }

    public function testDeleteSevaralNoRole()
    {
        $this->expectOutputRegex('#\[#');
        $this->getV1("delete-several-roles-utilisateur.php?id_u=2&id_e=1");
    }

    public function testDeleteSeveralOneRole(): void
    {
        $this->expectOutputRegex('#ok#');
        $this->getV1('delete-several-roles-utilisateur.php?id_u=2&id_e=1&role=admin');
        $list = $this->getInternalAPI()->get('/utilisateur/2/role');
        static::assertSame('aucun droit', $list[0]['role']);
    }

    private function getEntityByRole(int $id_u): array
    {
        $entity_by_role = [];
        foreach ($this->getInternalAPI()->get("/utilisateur/$id_u/role") as $role_info) {
            $entity_by_role[$role_info['role']] = $role_info['id_e'];
        }
        return $entity_by_role;
    }
}
