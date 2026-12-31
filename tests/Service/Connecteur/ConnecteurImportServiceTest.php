<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Connecteur;

use Exception;
use Pastell\Service\Connecteur\ConnecteurActionService;
use Pastell\Service\Connecteur\ConnecteurImportService;
use PastellTestCase;

final class ConnecteurImportServiceTest extends PastellTestCase
{
    private function getConnecteurImportService(): ConnecteurImportService
    {
        return $this->getObjectInstancier()->getInstance(ConnecteurImportService::class);
    }

    /**
     * @throws Exception
     */
    public function testImportEncrypted(): void
    {
        $this->getConnecteurImportService()->import(
            11,
            (string)file_get_contents(__DIR__ . '/../../../test/PHPUnit/controler/fixtures/mailsec_export_12345678.json'),
            '12345678',
            1
        );

        self::assertSame(
            'test_secure_import@example.org',
            $this->getDonneesFormulaireFactory()->getConnecteurEntiteFormulaire(11)->get('mailsec_reply_to')
        );
        self::assertSame(
            ConnecteurImportService::IMPORT_MESSAGE,
            $this->getObjectInstancier()->getInstance(ConnecteurActionService::class)->getByIdCe(11)[0]['message']
        );
    }

    /**
     * @throws Exception
     */
    public function testImportPlain(): void
    {
        $this->getConnecteurImportService()->import(
            11,
            json_encode(['metadata' => ['mailsec_reply_to' => 'johndoe@example.invalid']], JSON_THROW_ON_ERROR),
            '',
            1
        );

        self::assertSame(
            'johndoe@example.invalid',
            $this->getDonneesFormulaireFactory()->getConnecteurEntiteFormulaire(11)->get('mailsec_reply_to')
        );
    }
}
