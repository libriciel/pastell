<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use ForbiddenException;
use NotFoundException;
use Pastell\Service\Droit\DroitService;
use RoleSQL;

final class RoleDelegationService
{
    public function __construct(
        private readonly UtilisateurRoleService $utilisateurRoleService,
        private readonly RoleSQL $roleSQL,
        private readonly UserInfoService $userInfoService,
    ) {
    }

    public function getAuthorizedRoleToDelegate(int $id_u): array
    {
        return $this->getDelegableRoles($this->utilisateurRoleService->getAllDroit($id_u));
    }

    public function canDelegateRole(int $id_u, string $role, int $id_e): bool
    {
        $droit_delegant = $this->utilisateurRoleService->getDroitsForEntite($id_u, $id_e);
        foreach ($this->getDelegableRoles($droit_delegant) as $role_info) {
            if ($role_info['role'] === $role) {
                return true;
            }
        }
        return false;
    }

    /**
     * @throws NotFoundException
     * @throws ForbiddenException
     */
    public function delegateRole(int $id_u_delegant, int $id_u, string $role, int $id_e): bool
    {
        $this->checkCanDelegateRole($id_u_delegant, $id_u, $role, $id_e);
        if ($this->utilisateurRoleService->hasRole($id_u, $role, $id_e)) {
            return false;
        }
        $this->utilisateurRoleService->addRole($id_u, $role, $id_e);
        return true;
    }

    /**
     * @throws NotFoundException
     * @throws ForbiddenException
     */
    public function replaceDelegatedRoles(int $id_u_delegant, int $id_u, int $id_e, array $role_list): void
    {
        foreach ($role_list as $role) {
            $this->checkCanDelegateRole($id_u_delegant, $id_u, (string)$role, $id_e);
        }
        $this->utilisateurRoleService->replaceRolesForEntite($id_u, $id_e, $role_list);
    }

    /**
     * @throws NotFoundException
     */
    public function revokeRole(int $id_u, string $role, int $id_e): void
    {
        $this->userInfoService->getExistingInfo($id_u);
        if ($role !== DroitService::AUCUN_DROIT) {
            $this->checkRoleExists($role);
        }
        $this->utilisateurRoleService->removeRole($id_u, $role, $id_e);
    }

    /**
     * @throws NotFoundException
     */
    public function revokeAllRolesForEntite(int $id_u, int $id_e): void
    {
        $this->userInfoService->getExistingInfo($id_u);
        $this->utilisateurRoleService->removeAllRolesForEntite($id_u, $id_e);
    }

    /**
     * @throws NotFoundException
     */
    public function getUserRoles(int $id_u): array
    {
        $this->userInfoService->getExistingInfo($id_u);
        return $this->utilisateurRoleService->getRole($id_u);
    }

    public function getDelegableRoles(array $droit_list): array
    {
        $droit_set = array_flip($droit_list);
        $forbidden_role_list = [];
        foreach ($this->roleSQL->getAllRoleDroit() as $role_droit) {
            if (!isset($droit_set[$role_droit['droit']])) {
                $forbidden_role_list[$role_droit['role']] = true;
            }
        }

        $result = [];
        foreach ($this->roleSQL->getAllRole() as $role_info) {
            if (!isset($forbidden_role_list[$role_info['role']])) {
                $result[] = ['role' => $role_info['role'], 'libelle' => $role_info['libelle']];
            }
        }
        return $result;
    }

    /**
     * @throws NotFoundException
     * @throws ForbiddenException
     */
    private function checkCanDelegateRole(int $id_u_delegant, int $id_u, string $role, int $id_e): void
    {
        $this->userInfoService->getExistingInfo($id_u);
        $this->checkRoleExists($role);
        if (!$this->canDelegateRole($id_u_delegant, $role, $id_e)) {
            throw new ForbiddenException(
                "Vous ne pouvez pas attribuer le rôle $role : il contient des droits que vous ne possédez pas sur cette entité"
            );
        }
    }

    /**
     * @throws NotFoundException
     */
    private function checkRoleExists(string $role): void
    {
        if (!$this->roleSQL->getInfo($role)) {
            throw new NotFoundException("Le role spécifié n'existe pas {role=$role}");
        }
    }
}
