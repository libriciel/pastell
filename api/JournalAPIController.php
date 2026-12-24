<?php

use Aws\S3\Exception\S3Exception;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Journal\JournalConsultationService;
use Pastell\Service\Journal\JournalExportService;

class JournalAPIController extends BaseAPIController
{
    private const FORMAT_CSV = 'csv';
    private const RESOURCE_JETON = 'jeton';

    public function __construct(
        private readonly JournalConsultationService $journalConsultationService,
        private readonly JournalExportService $journalExportService,
        private readonly TmpFolder $tmpFolder,
    ) {
    }

    /**
     * @throws NotFoundException
     * @throws ForbiddenException
     * @throws S3Exception
     * @throws Exception
     */
    public function get()
    {
        if ($this->getFromQueryArgs(0)) {
            return $this->getEvent();
        }

        $id_e = (int)$this->getFromRequest('id_e', 0);
        $this->checkDroitFor($id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE);

        if ($this->getFromRequest('format') === self::FORMAT_CSV) {
            $this->sendCsv($id_e);
        }
        return $this->getEventList($id_e);
    }

    /**
     * @deprecated 4.1.27 Use get() instead
     * @throws NotFoundException
     * @throws ForbiddenException
     * @throws S3Exception
     */
    public function detail()
    {
        return $this->getEvent();
    }

    /**
     * @deprecated 4.1.27 Use get() instead
     * @throws NotFoundException
     * @throws ForbiddenException
     * @throws S3Exception
     */
    public function getPreuve()
    {
        $this->sendProof((int)$this->getFromQueryArgs(0));
    }

    private function getEventList(int $id_e): array
    {
        $journal_list = $this->journalConsultationService->getList(
            $id_e,
            (string)$this->getFromRequest('type', ''),
            (string)$this->getFromRequest('id_d', ''),
            (int)$this->getFromRequest('id_user', 0),
            (int)$this->getFromRequest('offset', 0),
            (int)$this->getFromRequest('limit', JournalSQL::DEFAULT_LIMIT),
            (string)$this->getFromRequest('recherche', ''),
            (string)$this->getFromRequest('date_debut', ''),
            (string)$this->getFromRequest('date_fin', ''),
            with_preuve: false
        );
        return array_map($this->formatEvent(...), $journal_list);
    }

    /**
     * @throws Exception
     */
    private function sendCsv(int $id_e): never
    {
        $type = (string)$this->getFromRequest('type', '');
        $id_d = (string)$this->getFromRequest('id_d', '');

        $tmp_folder = $this->tmpFolder->create();
        try {
            $csv_path = "$tmp_folder/export.csv";
            $csvOutput = new CSVoutput();
            $csvOutput->setOutputFile($csv_path);
            $this->journalExportService->writeCsvWithLabels(
                $csvOutput,
                $id_e,
                $type,
                $id_d,
                (int)$this->getFromRequest('id_user', 0),
                (string)$this->getFromRequest('recherche', ''),
                (string)$this->getFromRequest('date_debut', ''),
                (string)$this->getFromRequest('date_fin', ''),
                (int)$this->getFromRequest('offset', 0),
                (int)$this->getFromRequest('limit', JournalSQL::DEFAULT_LIMIT),
                (bool)$this->getFromRequest('csv_entete_colonne', false)
            );
            header_wrapper('Content-type: text/csv; charset=utf-8');
            header_wrapper("Content-disposition: attachment; filename=pastell-export-journal-$id_e-$type-$id_d.csv");
            readfile($csv_path);
        } finally {
            $this->tmpFolder->delete($tmp_folder);
        }

        exit_wrapper(0);
    }

    /**
     * @throws NotFoundException
     * @throws ForbiddenException
     * @throws S3Exception
     */
    private function getEvent(): array
    {
        $id_j = (int)$this->getFromQueryArgs(0);
        $resource = $this->getFromQueryArgs(1);
        if ($resource === self::RESOURCE_JETON) {
            $this->sendProof($id_j);
        }
        if ($resource) {
            throw new NotFoundException("Ressource $resource non trouvée");
        }

        $journal_info = $this->getReadableEvent($id_j);
        $journal_info['preuve'] = base64_encode($journal_info['preuve']);
        return $this->formatEvent($journal_info);
    }

    /**
     * @throws NotFoundException
     * @throws ForbiddenException
     * @throws S3Exception
     */
    private function sendProof(int $id_j): never
    {
        $journal_info = $this->getReadableEvent($id_j);

        header_wrapper('Content-type: application/timestamp-reply');
        header_wrapper("Content-disposition: attachment; filename=pastell-journal-preuve-$id_j.tsr");
        echo $journal_info['preuve'];

        exit_wrapper(0);
    }

    /**
     * @throws NotFoundException
     * @throws ForbiddenException
     * @throws S3Exception
     */
    private function getReadableEvent(int $id_j): array
    {
        $journal_info = $this->journalConsultationService->getExistingAllInfo($id_j);
        $this->checkDroitFor($journal_info['id_e'], DroitService::DROIT_JOURNAL, DroitType::LECTURE);
        return $journal_info;
    }

    private function formatEvent(array $journal_info): array
    {
        foreach (['id_j', 'type', 'id_e', 'id_u'] as $key) {
            $journal_info[$key] = (string)$journal_info[$key];
        }
        return $journal_info;
    }
}
