<?php

use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Utilisateur\RoleDelegationService;
use Pastell\Service\Utilisateur\RoleService;
use Pastell\Service\Utilisateur\UserInfoService;

class UtilisateurRoleAPIController extends BaseAPIController
{
    public const ALL_ROLES = 'ALL_ROLES';

    public function __construct(
        private readonly EntityInfoService $entityInfoService,
        private readonly RoleDelegationService $roleDelegationService,
        private readonly RoleService $roleService,
        private readonly UserInfoService $userInfoService,
    ) {
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function get()
    {
        $id_u = (int)$this->getFromQueryArgs(0);
        $id_e = (int)$this->getFromRequest('id_e', 0);
        $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::LECTURE);

        $result = [];
        foreach ($this->roleDelegationService->getUserRoles($id_u) as $id_u_role => $role_info) {
            $result[$id_u_role] = [
                'id_u' => (string)$role_info['id_u'],
                'role' => $role_info['role'],
                'id_e' => (string)$role_info['id_e'],
                'droits' => $this->roleService->getUnrestrictedDroitList($role_info['role']),
            ];
        }
        return $result;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function post()
    {
        $id_u = (int)$this->getFromQueryArgs(0);
        $role = (string)$this->getFromRequest('role');
        $id_e = (int)$this->getFromRequest('id_e');
        return $this->addRole($id_u, $role, $id_e);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function delete()
    {
        $id_u = (int)$this->getFromQueryArgs(0);
        $role = (string)$this->getFromRequest('role');
        $id_e = (int)$this->getFromRequest('id_e');
        return $this->deleteRole($id_u, $role, $id_e);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    public function compatV1Edition()
    {
        if ($this->getFromQueryArgs(2) === 'add') {
            return $this->addSeveralRoles();
        }
        return $this->deleteSeveralRoles();
    }

    /**
     * @deprecated 4.1.27 Use compatV1Edition() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    public function addSeveralAction()
    {
        return $this->addSeveralRoles();
    }

    /**
     * @deprecated 4.1.27 Use compatV1Edition() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    public function deleteSeveralAction()
    {
        return $this->deleteSeveralRoles();
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function addRole(int $id_u, string $role, int $id_e): array
    {
        $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
        $this->roleDelegationService->delegateRole((int)$this->getUtilisateurId(), $id_u, $role, $id_e);
        return ['result' => self::RESULT_OK];
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function deleteRole(int $id_u, string $role, int $id_e): array
    {
        $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
        if ($role === self::ALL_ROLES) {
            $this->roleDelegationService->revokeAllRolesForEntite($id_u, $id_e);
        } else {
            $this->roleDelegationService->revokeRole($id_u, $role, $id_e);
        }
        return ['result' => self::RESULT_OK];
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    private function addSeveralRoles(): array
    {
        $request = $this->getRequest();
        $id_u = (int)$this->userInfoService->getUserFromData($request)['id_u'];
        $id_e = 0;
        if ($this->getFromRequest('id_e', 0)) {
            $id_e = (int)$this->entityInfoService->getEntityFromData($request)['id_e'];
        }
        $roles = $this->getFromRequest('role');
        if (!$roles) {
            return [];
        }
        $role_list = is_array($roles) ? $roles : [$roles];

        if ($this->getFromRequest('deleteRoles', false)) {
            $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
            $this->roleDelegationService->replaceDelegatedRoles(
                (int)$this->getUtilisateurId(),
                $id_u,
                $id_e,
                $role_list
            );
            $result = array_fill(0, count($role_list), ['result' => self::RESULT_OK]);
        } else {
            $result = [];
            foreach ($role_list as $role) {
                $result[] = $this->addRole($id_u, (string)$role, $id_e);
            }
        }
        return is_array($roles) ? $result : $result[0];
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    private function deleteSeveralRoles(): array
    {
        $request = $this->getRequest();
        $id_u = (int)$this->userInfoService->getUserFromData($request)['id_u'];
        $id_e = (int)$this->entityInfoService->getEntityFromData($request)['id_e'];
        $roles = $this->getFromRequest('role');
        if (!$roles) {
            return [];
        }
        $role_list = is_array($roles) ? $roles : [$roles];

        $result = [];
        foreach ($role_list as $role) {
            $result[] = $this->deleteRole($id_u, (string)$role, $id_e);
        }
        return is_array($roles) ? $result : $result[0];
    }
}
