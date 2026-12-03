<?php

declare(strict_types=1);

namespace Pastell\Service\Entite;

use EntiteSQL;
use Pastell\Service\Utilisateur\UtilisateurEntiteService;

final class EntityNavigationService
{
    public function __construct(
        private readonly UtilisateurEntiteService $utilisateurEntiteService,
        private readonly EntityHierarchyService $entityHierarchyService,
        private readonly EntityInfoService $entityInfoService,
        private readonly EntiteSQL $entiteSQL,
    ) {
    }

    public function getNavigation(int $id_u, int $id_e): array
    {
        $allowed_id_e_list = $this->utilisateurEntiteService->getEntiteWithAnyDroit($id_u);
        if (!$allowed_id_e_list) {
            return [];
        }

        $root_navigation = [
            'is_root' => true,
            'id_e' => RootEntity::ID_E,
            'name' => RootEntity::DENOMINATION,
            'children' => $this->entityHierarchyService->getNavigationChildren(RootEntity::ID_E, $allowed_id_e_list),
            'is_last' => $id_e === RootEntity::ID_E,
        ];
        $navigation = [$root_navigation];
        if ($id_e === RootEntity::ID_E) {
            return $navigation;
        }

        $ancestor_list = $this->entityHierarchyService->getNavigationAncestors($id_e, $allowed_id_e_list);
        foreach ($ancestor_list as $ancestor_info) {
            $navigation[] = [
                'is_root' => false,
                'id_e' => $ancestor_info['id_e'],
                'name' => $this->entityInfoService->getDenomination((int)$ancestor_info['id_e']),
                'same_level_entities' => $this->utilisateurEntiteService->getChildrenWithAnyDroit(
                    (int)$ancestor_info['entite_mere'],
                    $id_u
                ),
                'is_last' => false,
                'has_children' => true,
            ];
        }

        $navigation[] = [
            'is_root' => false,
            'id_e' => $id_e,
            'name' => $this->entityInfoService->getDenomination($id_e),
            'same_level_entities' => $this->utilisateurEntiteService->getChildrenWithAnyDroit(
                (int)$this->entiteSQL->getEntiteMere($id_e),
                $id_u
            ),
            'children' => $this->entityHierarchyService->getNavigationChildren($id_e, $allowed_id_e_list),
            'has_children' => false,
            'is_last' => true,
        ];
        return $navigation;
    }
}
