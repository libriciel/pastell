<?php

declare(strict_types=1);

namespace Pastell\Service\Mailsec;

use DonneesFormulaire;
use DonneesFormulaireException;
use Exception;
use JournalEventType;
use MailSecInfo;
use NotFoundException;
use Pastell\Service\Document\DocumentFile;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireFileService;
use Pastell\Service\Journal\JournalEntryService;
use UnrecoverableException;

final class MailsecFileService
{
    private const FILE_NOT_FOUND_MESSAGE = "Ce fichier n'existe pas";

    public function __construct(
        private readonly JournalEntryService $journalEntryService,
        private readonly DonneesFormulaireFileService $donneesFormulaireFileService,
    ) {
    }

    public function isFieldExposed(?DonneesFormulaire $donneesFormulaire, string $field): bool
    {
        if ($donneesFormulaire === null || $field === '') {
            return false;
        }
        return $donneesFormulaire->getFormulaire()->getField($field) !== false;
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function getFileToDownload(
        MailSecInfo $mailSecInfo,
        string $field,
        int $num,
        bool $is_response_file,
    ): DocumentFile {
        $donneesFormulaire = $this->getExposedDonneesFormulaire($mailSecInfo, $field, $is_response_file);

        $file_path = $donneesFormulaire->getFilePath($field, $num);
        if (!file_exists($file_path)) {
            throw new NotFoundException(self::FILE_NOT_FOUND_MESSAGE);
        }
        $file_name = $donneesFormulaire->getFileName($field, $num);

        $this->journalEntryService->add(
            JournalEventType::DOCUMENT_CONSULTATION,
            (int) $mailSecInfo->id_e,
            (string) $mailSecInfo->id_d,
            'Consulté',
            "{$mailSecInfo->email} a consulté le fichier $file_name"
        );

        return new DocumentFile($file_path, $file_name, (string) $donneesFormulaire->getContentType($field, $num));
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function sendArchive(MailSecInfo $mailSecInfo, string $field, bool $is_response_file): void
    {
        $donneesFormulaire = $this->getExposedDonneesFormulaire($mailSecInfo, $field, $is_response_file);
        $id_d = $is_response_file ? $mailSecInfo->id_d_reponse : $mailSecInfo->id_d;

        $this->donneesFormulaireFileService->sendArchive(
            $donneesFormulaire,
            (int) $mailSecInfo->id_e,
            (string) $id_d,
            $field,
        );
    }

    /**
     * @throws NotFoundException
     * @throws DonneesFormulaireException
     */
    public function deleteResponseFile(MailSecInfo $mailSecInfo, string $field, int $num): void
    {
        $this->getExposedDonneesFormulaire($mailSecInfo, $field, true)->removeFile($field, $num);
    }

    /**
     * @throws NotFoundException
     */
    private function getExposedDonneesFormulaire(
        MailSecInfo $mailSecInfo,
        string $field,
        bool $is_response_file,
    ): DonneesFormulaire {
        $donneesFormulaire = $is_response_file
            ? $mailSecInfo->donneesFormulaireReponse
            : $mailSecInfo->donneesFormulaire;
        if (!$this->isFieldExposed($donneesFormulaire, $field)) {
            throw new NotFoundException(self::FILE_NOT_FOUND_MESSAGE);
        }
        return $donneesFormulaire;
    }
}
