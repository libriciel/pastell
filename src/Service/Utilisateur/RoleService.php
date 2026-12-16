<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use AnnuaireRoleSQL;
use Pastell\Service\Notification\NotificationService;
use RoleDroit;
use RoleSQL;
use UnrecoverableException;

final class RoleService
{
    public function __construct(
        private readonly RoleSQL $roleSQL,
        private readonly RoleDroit $roleDroit,
        private readonly NotificationService $notificationService,
        private readonly DroitService $droitService,
        private readonly UtilisateurRoleService $utilisateurRoleService,
        private readonly AnnuaireRoleSQL $annuaireRoleSQL,
    ) {
    }

    public function getAllRole(): array
    {
        return $this->roleSQL->getAllRole();
    }

    public function getAllRoleWithAucunDroit(): array
    {
        $role_list = $this->getAllRole();
        $role_list[] = ['role' => DroitService::AUCUN_DROIT, 'libelle' => DroitService::AUCUN_DROIT];
        return $role_list;
    }

    public function getInfo(string $role): ?array
    {
        return $this->roleSQL->getInfo($role) ?: null;
    }

    /**
     * @throws UnrecoverableException
     */
    public function deleteRole(string $role): void
    {
        if ($this->utilisateurRoleService->anybodyHasRole($role)) {
            throw new UnrecoverableException("Le rôle $role est attribué à des utilisateurs");
        }
        if ($this->annuaireRoleSQL->getNbByRole($role) > 0) {
            throw new UnrecoverableException("Le rôle $role est utilisé dans l'annuaire");
        }
        $this->roleSQL->delete($role);
    }

    public function editRole(string $role, string $libelle, bool $is_new): string
    {
        $role = preg_replace('/\s+/', '_', $role);
        if ($is_new) {
            $this->createRole($role, $libelle);
        } else {
            $this->saveRole($role, $libelle);
        }
        return $role;
    }

    public function saveRole(string $role, string $libelle): void
    {
        if ($this->roleSQL->exists($role)) {
            $this->roleSQL->updateLibelle($role, $libelle);
        } else {
            $this->roleSQL->insert($role, $libelle);
        }
    }

    public function createRole(string $role, string $libelle): void
    {
        $this->saveRole($role, $libelle);
        $this->addDroit($role, DroitService::getDroitFor(DroitService::DROIT_JOURNAL, DroitType::LECTURE));
        $this->addDroit($role, DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE));
    }

    public function addDroit(string $role, string $droit): void
    {
        if (!$this->roleSQL->hasDroit($role, $droit)) {
            $this->roleSQL->insertDroit($role, $droit);
        }
    }

    public function getDroitMap(array $all_droit, string $role): array
    {
        $result = array_fill_keys($all_droit, false);
        foreach ($this->roleSQL->getDroitList($role) as $droit) {
            $result[$droit] = true;
        }
        return $result;
    }

    public function getUnrestrictedDroitMap(string $role): array
    {
        return $this->droitService->clearRestrictedDroit(
            $this->getDroitMap($this->roleDroit->getAllDroit(), $role)
        );
    }

    public function getUnrestrictedDroitList(string $role): array
    {
        $result = [];
        foreach ($this->roleSQL->getDroitList($role) as $droit) {
            if (!$this->droitService->isRestrictedDroit($droit)) {
                $result[] = $droit;
            }
        }
        return $result;
    }

    public function updateDroit(string $role, array $droit): void
    {
        $droit = $this->roleDroit->filterExistingRolesDroits($droit);
        $oldDroit = $this->roleDroit->filterExistingRolesDroits($this->roleSQL->getDroitList($role));
        $this->roleSQL->deleteAllDroit($role);
        foreach ($droit as $droit_name) {
            $this->roleSQL->insertDroit($role, $droit_name);
        }
        if (array_diff($oldDroit, $droit)) {
            $this->notificationService->revokeInvalidForRole($role);
        }
    }
}
