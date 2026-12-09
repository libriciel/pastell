<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use JournalEventType;
use Pastell\Service\Entite\EntityHierarchyService;
use Pastell\Service\Journal\JournalEntryService;
use UserTokenSQL;
use UtilisateurSQL;

final class PasswordInvalidationService
{
    public function __construct(
        private readonly UtilisateurSQL $utilisateurSQL,
        private readonly UserTokenSQL $userTokenSQL,
        private readonly JournalEntryService $journalEntryService,
        private readonly EntityHierarchyService $entityHierarchyService,
    ) {
    }

    public function invalidate(int $id_u, bool $with_tokens = false): PasswordInvalidationStatus
    {
        return $this->invalidateUser($id_u, $with_tokens);
    }

    public function invalidateByEntity(
        int $id_e,
        bool $with_children = false,
        bool $with_tokens = false,
    ): int {
        $id_e_list = [$id_e];
        if ($with_children) {
            foreach ($this->entityHierarchyService->getAllChildren($id_e) as $child_info) {
                $id_e_list[] = (int)$child_info['id_e'];
            }
        }
        $user_id_list = [];
        foreach ($id_e_list as $entity_id) {
            foreach ($this->utilisateurSQL->getAllByBaseEntite($entity_id) as $user_info) {
                $user_id_list[] = (int)$user_info['id_u'];
            }
        }
        return $this->invalidateList($user_id_list, $with_tokens);
    }

    public function invalidateAll(bool $with_tokens = false): int
    {
        return $this->invalidateList($this->utilisateurSQL->getAllIds(), $with_tokens);
    }

    public function isSessionInvalidated(int $id_u, int $connected_at): bool
    {
        $session_invalidated_at = $this->utilisateurSQL->getSessionInvalidatedAt($id_u);
        return $session_invalidated_at !== null && $connected_at <= strtotime($session_invalidated_at . ' UTC');
    }

    private function invalidateUser(int $id_u, bool $with_tokens): PasswordInvalidationStatus
    {
        $user_info = $this->utilisateurSQL->getInfo($id_u);
        if (!$user_info) {
            return PasswordInvalidationStatus::NOT_FOUND;
        }
        $this->utilisateurSQL->updatePasswordHash($id_u, '');
        $this->utilisateurSQL->clearPasswordResetToken($id_u);
        $this->utilisateurSQL->setSessionInvalidatedAt($id_u, gmdate('Y-m-d H:i:s'));
        $message = "Mot de passe de {$user_info['login']} ({$id_u}) invalidé";
        if ($with_tokens) {
            $this->userTokenSQL->deleteAllForUser($id_u);
            $message .= ' et jetons API supprimés';
        }
        $this->journalEntryService->addActionAutomatique(
            JournalEventType::USER_MODIFICATION,
            (int)$user_info['id_e'],
            JournalEntryService::NO_ID_D,
            'mot de passe invalidé',
            $message,
        );
        return PasswordInvalidationStatus::INVALIDATED;
    }

    private function invalidateList(array $user_id_list, bool $with_tokens): int
    {
        $invalidated_count = 0;
        foreach ($user_id_list as $id_u) {
            if ($this->invalidateUser($id_u, $with_tokens) === PasswordInvalidationStatus::INVALIDATED) {
                ++$invalidated_count;
            }
        }
        return $invalidated_count;
    }
}
