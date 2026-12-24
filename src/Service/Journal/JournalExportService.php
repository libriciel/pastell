<?php

declare(strict_types=1);

namespace Pastell\Service\Journal;

use CSVoutput;
use Generator;
use JournalSQL;

final class JournalExportService
{
    private const CSV_HEADERS = [
        'id_journal',
        'type',
        'id_entite',
        'id_utilisateur',
        'id_document',
        'action',
        'message',
        'date',
        'horodatage',
        'message_horodate',
        'type_document',
        'numero_acte',
        'collectivite_libelle',
        'utilisateur_nom',
        'utilisateur_prenom',
        'collectivite_siren',
    ];

    public function __construct(
        private readonly JournalSQL $journalSQL,
        private readonly JournalConsultationService $journalConsultationService,
    ) {
    }

    public function streamRows(
        int $id_e,
        string $type,
        string $id_d,
        int $id_u,
        string $recherche,
        string $date_debut,
        string $date_fin,
        int $offset = 0,
        int $limit = -1,
        bool $tri_croissant = false,
        bool $buffered = false
    ): Generator {
        foreach (
            $this->journalSQL->streamList(
                $id_e,
                $type,
                $id_d,
                $id_u,
                $recherche,
                $date_debut,
                $date_fin,
                $offset,
                $limit,
                $tri_croissant,
                $buffered
            ) as $row
        ) {
            unset($row['preuve']);
            yield $row;
        }
    }

    public function writeCsv(
        CSVoutput $csvOutput,
        int $id_e,
        string $type,
        string $id_d,
        int $id_u,
        string $recherche,
        string $date_debut,
        string $date_fin,
        bool $with_headers
    ): void {
        $csvOutput->begin();
        if ($with_headers) {
            $csvOutput->displayLine(self::CSV_HEADERS);
        }
        foreach ($this->streamRows($id_e, $type, $id_d, $id_u, $recherche, $date_debut, $date_fin) as $row) {
            $csvOutput->displayLine($row);
        }
        $csvOutput->end();
    }

    public function writeCsvWithLabels(
        CSVoutput $csvOutput,
        int $id_e,
        string $type,
        string $id_d,
        int $id_u,
        string $recherche,
        string $date_debut,
        string $date_fin,
        int $offset,
        int $limit,
        bool $with_headers
    ): void {
        // Buffered: resolving the labels may run other queries while the rows are being read
        $rows = $this->streamRows(
            $id_e,
            $type,
            $id_d,
            $id_u,
            $recherche,
            $date_debut,
            $date_fin,
            $offset,
            $limit,
            tri_croissant: true,
            buffered: true
        );
        $csvOutput->begin();
        foreach ($rows as $row) {
            $row = $this->journalConsultationService->addDocumentTypeLabels($row);
            if ($with_headers) {
                $csvOutput->displayLine(array_keys($row));
                $with_headers = false;
            }
            $row['message'] = $this->toSingleLine($row['message']);
            $row['message_horodate'] = $this->toSingleLine($row['message_horodate']);
            $csvOutput->displayLine($row);
        }
        $csvOutput->end();
    }

    private function toSingleLine(string $text): string
    {
        return str_replace(["\r\n", "\n", "\r"], ' ', $text);
    }
}
