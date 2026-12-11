<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use Pastell\Service\Entite\EntityHierarchyService;
use UtilisateurRoleSQL;
use UtilisateurSQL;

final class UtilisateurListService
{
    public const NB_UTILISATEUR_DISPLAY = 50;

    public function __construct(
        private readonly UtilisateurSQL $utilisateurSQL,
        private readonly UtilisateurRoleSQL $utilisateurRoleSQL,
        private readonly EntityHierarchyService $entityHierarchyService,
    ) {
    }

    public function getAllWithRoles(
        int $id_e,
        bool $with_fille = false,
        string $role = '',
        string $search = '',
        int $offset = 0,
        ?int $limit = self::NB_UTILISATEUR_DISPLAY,
    ): array {
        $all = $this->utilisateurSQL->getAllByEntite($id_e, $with_fille, $role, $search, $offset, $limit);
        $rolesByUtilisateur = [];
        foreach ($this->utilisateurRoleSQL->getRoleWithLibelle(array_column($all, 'id_u')) as $userRole) {
            $rolesByUtilisateur[$userRole['id_u']][] = $userRole;
        }
        foreach ($all as $i => $utilisateur) {
            $all[$i]['all_role'] = $rolesByUtilisateur[$utilisateur['id_u']] ?? [];
        }
        return $all;
    }

    public function getAllWithRolesAndAncestors(
        int $id_e,
        bool $with_fille = false,
        string $role = '',
        string $search = '',
        int $offset = 0,
    ): array {
        $user_list = $this->getAllWithRoles($id_e, $with_fille, $role, $search, $offset);
        foreach ($user_list as $i => $user_info) {
            foreach ($user_info['all_role'] as $j => $role_info) {
                $user_list[$i]['all_role'][$j]['ancetre'] =
                    $this->entityHierarchyService->getAncestorDenominations((int)$role_info['entite_mere']);
            }
        }
        return $user_list;
    }

    public function getAllByBaseEntite(int $id_e): array
    {
        return $this->utilisateurSQL->getAllByBaseEntite($id_e);
    }

    public function countByEntite(int $id_e, bool $with_fille = false, string $role = '', string $search = ''): int
    {
        return $this->utilisateurSQL->countByEntite($id_e, $with_fille, $role, $search);
    }
}
