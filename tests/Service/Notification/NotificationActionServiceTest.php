<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Notification;

use NotificationSubscription;
use Pastell\Service\Notification\NotificationActionService;
use Pastell\Service\Notification\NotificationService;
use PastellTestCase;

final class NotificationActionServiceTest extends PastellTestCase
{
    private const TYPE = 'actes-generique';

    private NotificationActionService $notificationActionService;
    private NotificationService $notificationService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->notificationActionService = $this->getObjectInstancier()->getInstance(NotificationActionService::class);
        $this->notificationService = $this->getObjectInstancier()->getInstance(NotificationService::class);
    }

    private function getSubscribedActions(): array
    {
        $subscribed_action_list = [];
        foreach ($this->notificationActionService->getActionListWithSubscriptionState(1, 1, self::TYPE) as $action) {
            if ($action['checked']) {
                $subscribed_action_list[] = $action['id'];
            }
        }
        return $subscribed_action_list;
    }

    public function testGetSubscriptionsWithLabels(): void
    {
        $this->notificationService->subscribe(1, 1, self::TYPE, 'creation', false);

        $subscription = $this->notificationActionService->getSubscriptionsWithLabelsByUser(1)['1-' . self::TYPE];

        self::assertSame('Actes (générique) - déprécié', $subscription['type_name']);
        self::assertSame(['Créé'], $subscription['action']);
    }

    public function testUpdateSomeSubscriptions(): void
    {
        $this->notificationActionService->updateSubscriptions(1, 1, self::TYPE, ['creation' => 'on', 'unknown' => 'on', 'modification' => ''], false);

        self::assertSame(['creation'], $this->getSubscribedActions());
    }

    public function testUpdateAllSubscriptions(): void
    {
        $posted_values = array_fill_keys($this->notificationActionService->getNotifiableActionIds(self::TYPE), 'on');

        $this->notificationActionService->updateSubscriptions(1, 1, self::TYPE, $posted_values, true);

        $subscription = $this->notificationService->getSubscriptionsByUser(1)['1-' . self::TYPE];
        self::assertSame([NotificationSubscription::ALL_ACTION], $subscription['action']);
        self::assertSame(1, $subscription['daily_digest']);
    }

    public function testUpdateNoSubscription(): void
    {
        $this->notificationService->subscribe(1, 1, self::TYPE, 'creation', false);

        $this->notificationActionService->updateSubscriptions(1, 1, self::TYPE, [], false);

        self::assertSame([], $this->notificationService->getSubscriptionsByUser(1));
    }
}
