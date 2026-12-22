<?php

declare(strict_types=1);

namespace Pastell\Service\Annuaire;

final class AnnuaireSuggestionService
{
    public function __construct(
        private readonly AnnuaireContactService $annuaireContactService,
        private readonly AnnuaireGroupeService $annuaireGroupeService,
        private readonly AnnuaireRoleService $annuaireRoleService,
    ) {
    }

    public function getSuggestions(int $id_e, string $search, bool $mail_only): array
    {
        $suggestion_list = [];
        if (!$mail_only) {
            $group_label_list = array_merge(
                $this->annuaireGroupeService->searchGroupeLabels($id_e, $search),
                $this->annuaireRoleService->searchRoleLabels($id_e, $search),
                $this->annuaireGroupeService->searchInheritedGroupeLabels($id_e, $search),
                $this->annuaireRoleService->searchInheritedRoleLabels($id_e, $search),
            );
            foreach ($group_label_list as $group_label) {
                $suggestion_list[] = $group_label . "\n";
            }
        }
        return array_merge(
            $suggestion_list,
            $this->annuaireContactService->searchContactLabels($id_e, $search)
        );
    }
}
