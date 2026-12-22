<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Connecteur;

use Exception;
use Pastell\Service\Connecteur\ConnecteurExportService;
use Pastell\Service\Crypto;
use PastellTestCase;
use UnrecoverableException;

final class ConnecteurExportServiceTest extends PastellTestCase
{
    private function getConnecteurExportService(): ConnecteurExportService
    {
        return $this->getObjectInstancier()->getInstance(ConnecteurExportService::class);
    }

    /**
     * @throws Exception
     */
    public function testGetEncryptedExport(): void
    {
        $password = $this->getConnecteurExportService()->generatePassword(11);
        $encrypted_export = $this->getConnecteurExportService()->getEncryptedExport(11);

        $export = json_decode(
            $this->getObjectInstancier()->getInstance(Crypto::class)->decrypt($encrypted_export, $password),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        self::assertArrayHasKey('metadata', $export);
    }

    /**
     * @throws Exception
     */
    public function testExportPasswordExpired(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Export impossible : Expiration du mot de passe généré');
        $this->getConnecteurExportService()->getEncryptedExport(12);
    }

    public function testGetExportFileName(): void
    {
        self::assertSame('Mail_securise.json', $this->getConnecteurExportService()->getExportFileName(11));
    }
}
