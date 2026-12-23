<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Journal;

use ConnecteurFactory;
use Exception;
use Horodateur;
use OpensslTSWrapper;
use Pastell\Service\Journal\JournalProofService;
use PHPUnit\Framework\TestCase;

class JournalProofServiceTest extends TestCase
{
    private function getService(Horodateur|false $horodateur): JournalProofService
    {
        $connecteurFactory = $this->createStub(ConnecteurFactory::class);
        $connecteurFactory->method('getGlobalConnecteur')->willReturn($horodateur);
        $opensslTSWrapper = $this->createStub(OpensslTSWrapper::class);
        $opensslTSWrapper->method('getTimestampReplyString')->willReturn('Time stamp');
        return new JournalProofService($connecteurFactory, $opensslTSWrapper);
    }

    private function getHorodateurAccepting(string $expected_message): Horodateur
    {
        $horodateur = $this->createStub(Horodateur::class);
        $horodateur->method('verify')->willReturnCallback(
            static fn(string $message) => $message === $expected_message ?: throw new Exception('Verification: FAILED')
        );
        return $horodateur;
    }

    public function testGetProofAsText(): void
    {
        self::assertSame('Time stamp', $this->getService(false)->getProofAsText('preuve'));
    }

    public function testVerifyValid(): void
    {
        $service = $this->getService($this->getHorodateurAccepting('créé'));
        self::assertNull($service->getVerificationError('créé', 'preuve'));
    }

    public function testVerifyIsoMessage(): void
    {
        $service = $this->getService($this->getHorodateurAccepting("cr\xE9\xE9"));
        self::assertNull($service->getVerificationError('créé', 'preuve'));
    }

    public function testVerifyInvalid(): void
    {
        $service = $this->getService($this->getHorodateurAccepting('autre'));
        self::assertSame('Verification: FAILED', $service->getVerificationError('créé', 'preuve'));
    }

    public function testVerifyWithoutHorodateur(): void
    {
        self::assertSame(
            "Aucun horodateur n'est configuré",
            $this->getService(false)->getVerificationError('créé', 'preuve')
        );
    }
}
