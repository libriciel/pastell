<?php

declare(strict_types=1);

namespace Pastell\Service\Notification;

use DocumentTypeFactory;
use NotificationSubscription;

final class NotificationActionService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly DocumentTypeFactory $documentTypeFactory,
    ) {
    }

    public function getSubscriptionsWithLabelsByUser(int $id_u): array
    {
        $subscription_list = $this->notificationService->getSubscriptionsByUser($id_u);
        foreach ($subscription_list as $key => $subscription) {
            $documentType = $this->documentTypeFactory->getFluxDocumentType($subscription['type']);
            $subscription_list[$key]['type_name'] = $documentType->getName();
            $action = $documentType->getAction();
            foreach ($subscription['action'] as $i => $action_id) {
                $subscription_list[$key]['action'][$i] = $action->getActionName($action_id);
            }
        }
        return $subscription_list;
    }

    public function getNotifiableActionIds(string $type): array
    {
        return array_column($this->getNotifiableActionList($type), 'id');
    }

    public function getActionListWithSubscriptionState(int $id_u, int $id_e, string $type): array
    {
        return $this->notificationService->setSubscriptionStateOnActionList(
            $id_u,
            $id_e,
            $type,
            $this->getNotifiableActionList($type)
        );
    }

    public function updateSubscriptions(
        int $id_u,
        int $id_e,
        string $type,
        array $posted_values,
        bool $daily_digest,
    ): void {
        $this->notificationService->unsubscribeAll($id_u, $id_e, $type);
        $action_ids = $this->getNotifiableActionIds($type);
        $checked_action_ids = [];
        foreach ($action_ids as $action_id) {
            if (!empty($posted_values[$action_id])) {
                $checked_action_ids[] = $action_id;
            }
        }
        if ($checked_action_ids === []) {
            return;
        }
        if (count($checked_action_ids) === count($action_ids)) {
            $this->notificationService->subscribe(
                $id_u,
                $id_e,
                $type,
                NotificationSubscription::ALL_ACTION,
                $daily_digest
            );
            return;
        }
        foreach ($checked_action_ids as $action_id) {
            $this->notificationService->subscribe($id_u, $id_e, $type, $action_id, $daily_digest);
        }
    }

    private function getNotifiableActionList(string $type): array
    {
        return $this->documentTypeFactory->getFluxDocumentType($type)->getAction()->getActionWithNotificationPossible();
    }
}
