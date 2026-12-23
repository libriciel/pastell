<?php

declare(strict_types=1);

namespace Pastell\Service\Journal;

use ConnecteurFactory;
use Exception;
use Horodateur;
use OpensslTSWrapper;

final class JournalProofService
{
    public function __construct(
        private readonly ConnecteurFactory $connecteurFactory,
        private readonly OpensslTSWrapper $opensslTSWrapper,
    ) {
    }

    public function getProofAsText(string $preuve): string
    {
        return (string)$this->opensslTSWrapper->getTimestampReplyString($preuve);
    }

    public function getVerificationError(string $message_horodate, string $preuve): ?string
    {
        /** @var Horodateur|false $horodateur */
        $horodateur = $this->connecteurFactory->getGlobalConnecteur(Horodateur::CONNECTEUR_TYPE_ID);
        if (!$horodateur) {
            return "Aucun horodateur n'est configuré";
        }

        if ($this->verify($horodateur, $message_horodate, $preuve) === null) {
            return null;
        }
        // Entries timestamped before the migration to UTF-8 were signed in ISO-8859-1
        $iso_message = mb_convert_encoding($message_horodate, 'ISO-8859-1', 'UTF-8');
        return $this->verify($horodateur, $iso_message, $preuve);
    }

    private function verify(Horodateur $horodateur, string $message_horodate, string $preuve): ?string
    {
        try {
            $horodateur->verify($message_horodate, $preuve);
        } catch (Exception $e) {
            return $e->getMessage();
        }
        return null;
    }
}
