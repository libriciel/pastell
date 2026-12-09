<?php

declare(strict_types=1);

namespace Pastell\Service\Agent;

use CSV;
use GradeSQL;

final class GradeImportService
{
    private const CSV_DELIMITER = ';';
    private const CSV_COLUMN_COUNT = 6;

    public function __construct(
        private readonly GradeSQL $gradeSQL,
        private readonly CSV $csv,
    ) {
    }

    public function import(string $file_path): int
    {
        $this->gradeSQL->clean();

        $nb_grade = 0;
        foreach ($this->csv->get($file_path, self::CSV_DELIMITER) as $grade_data) {
            if (\count($grade_data) !== self::CSV_COLUMN_COUNT) {
                continue;
            }
            $this->gradeSQL->add($grade_data);
            $nb_grade++;
        }
        return $nb_grade;
    }
}
