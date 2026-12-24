<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Journal;

use CSVoutput;
use Pastell\Service\Journal\JournalEntryService;
use Pastell\Service\Journal\JournalExportService;
use PastellTestCase;
use JournalEventType;

class JournalExportServiceTest extends PastellTestCase
{
    private JournalExportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->getObjectInstancier()->getInstance(JournalExportService::class);
    }

    private function seed(): void
    {
        $this->getObjectInstancier()->getInstance(JournalEntryService::class)
            ->add(JournalEventType::TEST, 1, '', 'action', 'message export');
    }

    public function testStreamRows(): void
    {
        $this->seed();
        $rows = iterator_to_array($this->service->streamRows(1, '', '', 1, '', '', ''));
        static::assertNotEmpty($rows);
        static::assertSame('message export', $rows[0]['message']);
    }

    public function testStreamRowsSansPreuve(): void
    {
        $this->seed();
        $rows = iterator_to_array($this->service->streamRows(1, '', '', 1, '', '', ''));
        static::assertArrayNotHasKey('preuve', $rows[0]);
    }

    private function getCsv(bool $with_headers): string
    {
        $this->seed();
        ob_start();
        $this->service->writeCsv(new CSVoutput(), 1, '', '', 1, '', '', '', $with_headers);
        return (string)ob_get_clean();
    }

    public function testWriteCsv(): void
    {
        $csv_content = $this->getCsv(false);
        self::assertStringContainsString('message export', $csv_content);
        self::assertStringNotContainsString('id_journal', $csv_content);
    }

    public function testWriteCsvWithHeaders(): void
    {
        self::assertStringStartsWith('id_journal,type,id_entite', $this->getCsv(true));
    }

    private function getCsvWithLabels(int $offset, int $limit, bool $with_headers): array
    {
        $journalEntryService = $this->getObjectInstancier()->getInstance(JournalEntryService::class);
        $journalEntryService->add(JournalEventType::TEST, 1, '', 'action', "first\r\nmessage");
        $journalEntryService->add(JournalEventType::TEST, 1, '', 'action', 'second message');
        ob_start();
        $this->service->writeCsvWithLabels(
            new CSVoutput(),
            1,
            '',
            '',
            1,
            '',
            '',
            '',
            $offset,
            $limit,
            $with_headers
        );
        return explode("\n", trim((string)ob_get_clean()));
    }

    public function testCsvWithLabels(): void
    {
        $csv_lines = $this->getCsvWithLabels(0, 100, true);
        self::assertCount(3, $csv_lines);
        self::assertStringStartsWith('id_j,type,id_e', $csv_lines[0]);
        self::assertStringEndsWith('document_type_libelle,action_libelle', $csv_lines[0]);
        self::assertStringNotContainsString('preuve', $csv_lines[0]);
        self::assertStringContainsString('first message', $csv_lines[1]);
        self::assertStringContainsString('second message', $csv_lines[2]);
    }

    public function testCsvWithLabelsPaginated(): void
    {
        $csv_lines = $this->getCsvWithLabels(1, 1, false);
        self::assertCount(1, $csv_lines);
        self::assertStringContainsString('second message', $csv_lines[0]);
    }
}
