<?php

namespace Pastell\Tests\Service;

use NotificationDigestSQL;
use Pastell\Service\Notification\NotificationService;
use Pastell\Service\Utilisateur\MfaService;
use Pastell\Service\Utilisateur\UserEmailChangeService;
use Pastell\Service\Utilisateur\UtilisateurDeletionService;
use PastellTestCase;
use UserTokenSQL;
use UtilisateurSQL;

class UtilisateurDeletionServiceTest extends PastellTestCase
{
    public function testDelete(): void
    {
        $utilisateurSQL = $this->getObjectInstancier()->getInstance(UtilisateurSQL::class);
        $this->assertTrue($utilisateurSQL->exists(2));

        $entiteDeletionService = $this->getObjectInstancier()->getInstance(
            UtilisateurDeletionService::class
        );
        $entiteDeletionService->delete(2);
        $journal_message = $this->getJournalConsultationService()->getList()[0]['message'];
        $expected_journal_message = "Suppression de l'utilisateur eric (id_u=2)";
        $this->assertEquals(
            $expected_journal_message,
            $journal_message
        );
        $this->assertFalse($utilisateurSQL->exists(2));
        $log_message = $this->getLogRecords()[0]['message'];
        $this->assertMatchesRegularExpression(
            "#^Ajout au journal \(id_j=1\): 4 - 0 - 1 - 0 - Supprimé - " . preg_quote($expected_journal_message, '#') . "#",
            $log_message
        );
    }

    public function testDeleteCleansNotifications(): void
    {
        $notificationService = $this->getObjectInstancier()->getInstance(NotificationService::class);
        $notificationService->subscribe(2, 1, 'type-fake', 'action-fake', false);
        self::assertNotEmpty($notificationService->getSubscriptionsByUser(2));

        $this->getObjectInstancier()->getInstance(UtilisateurDeletionService::class)->delete(2);

        self::assertEmpty($notificationService->getSubscriptionsByUser(2));
    }

    public function testDeleteCleansTokens(): void
    {
        $userTokenSQL = $this->getObjectInstancier()->getInstance(UserTokenSQL::class);
        $userTokenSQL->create(2, 'token-test', 'my-token');
        self::assertNotEmpty($userTokenSQL->getTokensOfUser(2));

        $this->getObjectInstancier()->getInstance(UtilisateurDeletionService::class)->delete(2);

        self::assertEmpty($userTokenSQL->getTokensOfUser(2));
    }

    public function testDeleteCleansNewEmail(): void
    {
        $userEmailChangeService = $this->getObjectInstancier()->getInstance(UserEmailChangeService::class);
        $password = $userEmailChangeService->createRequest(2, 'newemail@example.invalid');
        self::assertNotEmpty($userEmailChangeService->getValidRequest($password));

        $this->getObjectInstancier()->getInstance(UtilisateurDeletionService::class)->delete(2);

        self::assertNull($userEmailChangeService->getValidRequest($password));
    }

    public function testDeleteCleansNotificationDigest(): void
    {
        $notificationDigestSQL = $this->getObjectInstancier()->getInstance(NotificationDigestSQL::class);
        $notificationDigestSQL->add('eric2@sigmalis.com', 1, 'id-d-fake', 'action-fake', 'type-fake', 'message-fake');
        self::assertNotEmpty($notificationDigestSQL->getAll());

        $this->getObjectInstancier()->getInstance(UtilisateurDeletionService::class)->delete(2);

        self::assertEmpty($notificationDigestSQL->getAll());
    }

    public function testDeleteCleansMfa(): void
    {
        $mfaService = $this->getObjectInstancier()->getInstance(MfaService::class);
        $this->enableMfa(2);
        $mfaService->regenerateRecoveryCodes(2);
        self::assertTrue($mfaService->isEnabled(2));
        self::assertSame(10, $mfaService->countRemainingRecoveryCodes(2));

        $this->getObjectInstancier()->getInstance(UtilisateurDeletionService::class)->delete(2);

        self::assertFalse($mfaService->isEnabled(2));
        self::assertSame(0, $mfaService->countRemainingRecoveryCodes(2));
    }
}
