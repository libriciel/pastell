<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Agent;

use Exception;
use GradeSQL;
use Pastell\Service\Agent\GradeImportService;
use PastellTestCase;
use TmpFolder;

final class GradeImportServiceTest extends PastellTestCase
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

    public function testImport(): void
    {
        $gradeSQL = $this->getObjectInstancier()->getInstance(GradeSQL::class);
        $gradeSQL->add(['', 'Ancienne filière', '', 'Ancien cadre', '', 'Ancien grade']);

        $file_path = $this->tmp_folder . '/grade.csv';
        file_put_contents(
            $file_path,
            "01;Administrative;0101;Attaché;010101;Attaché principal\n" .
            "invalid;line\n" .
            "02;Technique;0201;Ingénieur;020101;Ingénieur principal\n"
        );

        self::assertSame(2, $this->getObjectInstancier()->getInstance(GradeImportService::class)->import($file_path));
        self::assertSame(
            [
                'Administrative' => ['Attaché' => ['Attaché principal']],
                'Technique' => ['Ingénieur' => ['Ingénieur principal']],
            ],
            $gradeSQL->getAll()
        );
    }
}
