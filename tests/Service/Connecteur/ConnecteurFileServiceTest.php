<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Connecteur;

use Exception;
use Pastell\Service\Connecteur\ConnecteurFileService;
use PastellTestCase;
use UnrecoverableException;

final class ConnecteurFileServiceTest extends PastellTestCase
{
    private function getConnecteurFileService(): ConnecteurFileService
    {
        return $this->getObjectInstancier()->getInstance(ConnecteurFileService::class);
    }

    /**
     * @throws Exception
     */
    public function testGetFile(): void
    {
        $this->getDonneesFormulaireFactory()
            ->getConnecteurEntiteFormulaire(12)
            ->addFileFromData('champs5', 'test.txt', 'test file content');

        $file_path = $this->getConnecteurFileService()->getFilePath(12, 'champs5', 0);
        self::assertSame('test file content', file_get_contents($file_path));
        self::assertSame('test.txt', $this->getConnecteurFileService()->getFileName(12, 'champs5', 0));
    }

    /**
     * @throws Exception
     */
    public function testGetFileNotFound(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Ce fichier n'existe pas");
        $this->getConnecteurFileService()->getFilePath(12, 'champs5', 0);
    }
}
