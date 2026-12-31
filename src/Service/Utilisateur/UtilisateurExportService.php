<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use Pastell\Service\Entite\RootEntity;

final class UtilisateurExportService
{
    private const CSV_HEADER = ['id_u', 'login', 'prénom', 'nom', 'email', 'collectivité de base', 'id_e', 'rôles'];
    private const NO_ROLE_LABEL = 'Aucun droit';

    public function __construct(
        private readonly UtilisateurListService $utilisateurListService,
    ) {
    }

    public function getCsvLines(int $id_e, bool $with_fille, string $role, string $search): array
    {
        $csv_lines = [self::CSV_HEADER];
        $user_list = $this->utilisateurListService->getAllWithRoles($id_e, $with_fille, $role, $search, 0, null);
        foreach ($user_list as $user_info) {
            $csv_lines[] = [
                $user_info['id_u'],
                $user_info['login'],
                $user_info['prenom'],
                $user_info['nom'],
                $user_info['email'],
                $user_info['denomination'] ?: RootEntity::DENOMINATION,
                $user_info['id_e'],
                $this->getRoleLabels($user_info['all_role']),
            ];
        }
        return $csv_lines;
    }

    private function getRoleLabels(array $role_list): string
    {
        $role_label_list = [];
        foreach ($role_list as $role_info) {
            $role_label = $role_info['libelle'] ?: self::NO_ROLE_LABEL;
            $entity_denomination = $role_info['denomination'] ?: RootEntity::DENOMINATION;
            $role_label_list[] = "$role_label - $entity_denomination";
        }
        return implode(',', $role_label_list);
    }
}
