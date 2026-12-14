<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Entite;

use Pastell\Service\Entite\EntityExportService;
use Pastell\Service\Entite\RootEntity;
use PastellTestCase;

final class EntityExportServiceTest extends PastellTestCase
{
    public function testGetChildrenCsvLines(): void
    {
        $csv_lines = $this->getObjectInstancier()->getInstance(EntityExportService::class)
            ->getChildrenCsvLines(RootEntity::ID_E);

        self::assertSame(
            ['ID_E', 'SIREN', 'DENOMINATION', 'TYPE', 'DATE INSCRIPTION', 'ACTIVE', 'CENTRE DE GESTION'],
            $csv_lines[0]
        );
        self::assertCount(2, $csv_lines);
        self::assertSame('Bourg-en-Bresse', $csv_lines[1][2]);
    }

    public function testGetChildrenWithoutChild(): void
    {
        $csv_lines = $this->getObjectInstancier()->getInstance(EntityExportService::class)
            ->getChildrenCsvLines(self::ID_E_SERVICE);

        self::assertCount(1, $csv_lines);
    }
}
