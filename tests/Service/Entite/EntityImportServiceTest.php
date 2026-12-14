<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Entite;

use Exception;
use Pastell\Service\Entite\EntityImportService;
use Pastell\Service\Entite\EntityInfoService;
use PastellTestCase;
use TmpFolder;
use UnrecoverableException;

final class EntityImportServiceTest extends PastellTestCase
{
    private TmpFolder $tmpFolder;
    private string $tmp_folder;

    /**
     * @throws Exception
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpFolder = new TmpFolder();
        $this->tmp_folder = $this->tmpFolder->create();
    }

    protected function tearDown(): void
    {
        $this->tmpFolder->delete($this->tmp_folder);
        parent::tearDown();
    }

    private function createCsv(string $csv_content): string
    {
        $file_path = $this->tmp_folder . '/collectivite.csv';
        file_put_contents($file_path, $csv_content);
        return $file_path;
    }

    /**
     * @throws UnrecoverableException
     */
    public function testImport(): void
    {
        $file_path = $this->createCsv("Métropolis,677203002\nGotham\n");

        $nb_entity = $this->getObjectInstancier()->getInstance(EntityImportService::class)
            ->import($file_path, self::ID_E_COL, 0);

        self::assertSame(2, $nb_entity);
        $entityInfoService = $this->getObjectInstancier()->getInstance(EntityInfoService::class);
        $entity_info = $entityInfoService->getInfo(3);
        self::assertSame('Métropolis', $entity_info['denomination']);
        self::assertSame('677203002', $entity_info['siren']);
        self::assertSame(self::ID_E_COL, $entityInfoService->getParentId(3));
        self::assertSame('Gotham', $entityInfoService->getInfo(4)['denomination']);
    }

    public function testImportInvalidFormat(): void
    {
        $file_path = $this->createCsv("Métropolis,677203002\n\n");

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Le format du fichier csv est incorrect.');
        $this->getObjectInstancier()->getInstance(EntityImportService::class)
            ->import($file_path, self::ID_E_COL, 0);
    }
}
