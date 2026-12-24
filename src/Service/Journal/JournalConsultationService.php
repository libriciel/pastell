<?php

declare(strict_types=1);

namespace Pastell\Service\Journal;

use Aws\S3\Exception\S3Exception;
use DocumentTypeFactory;
use JournalEntry;
use JournalEventType;
use JournalSQL;
use NotFoundException;
use Pastell\Storage\StorageInterface;

final class JournalConsultationService
{
    public function __construct(
        private readonly JournalSQL $journalSQL,
        private readonly DocumentTypeFactory $documentTypeFactory,
        private readonly StorageInterface $storage,
        private readonly bool $use_external_storage_for_journal_proof,
    ) {
    }

    public function getList(
        int $id_e = 0,
        string $type = '',
        string $id_d = '',
        int $id_u = 0,
        int $offset = 0,
        int $limit = JournalSQL::DEFAULT_LIMIT,
        string $recherche = '',
        string $date_debut = '',
        string $date_fin = '',
        bool $tri_croissant = false,
        bool $with_preuve = true
    ): array {
        $result = $this->journalSQL->getAll($id_e, $type, $id_d, $id_u, $offset, $limit, $recherche, $date_debut, $date_fin, $tri_croissant);
        foreach ($result as $i => $line) {
            $result[$i] = $this->addDocumentTypeLabels($line);
            if (!$with_preuve) {
                unset($result[$i]['preuve']);
            } elseif ($result[$i]['preuve'] === '' && $this->use_external_storage_for_journal_proof) {
                $result[$i]['preuve'] = $this->getProof((int) $result[$i]['id_j']);
            }
        }
        return $result;
    }

    public function countAll(
        int $id_e,
        string $type,
        string $id_d,
        int $id_u,
        string $recherche,
        string $date_debut,
        string $date_fin
    ): int {
        return $this->journalSQL->countAll($id_e, $type, $id_d, $id_u, $recherche, $date_debut, $date_fin);
    }

    public function hasEntryForDocument(int $id_e, string $id_d): bool
    {
        return $this->countAll($id_e, '', $id_d, 0, '', '', '') > 0;
    }

    public function hasEntryForUser(int $id_e, int $id_u): bool
    {
        return $this->countAll($id_e, '', '', $id_u, '', '', '') > 0;
    }

    public function getInfo(int $id_j): ?JournalEntry
    {
        $result = $this->journalSQL->getInfo($id_j);
        if ($result === null) {
            return null;
        }

        if ($result->preuve === '' && $this->use_external_storage_for_journal_proof) {
            $result->preuve = $this->getProof($result->id_j);
        }

        return $result;
    }

    public function getAllInfo(int $id_j): array|false
    {
        $result = $this->journalSQL->getAllInfo($id_j);

        if (!$result) {
            return $result;
        }

        $result = $this->addDocumentTypeLabels($result);

        if ($result['preuve'] === '' && $this->use_external_storage_for_journal_proof) {
            $result['preuve'] = $this->getProof((int) $id_j);
        }

        return $result;
    }

    /**
     * @throws NotFoundException
     * @throws S3Exception
     */
    public function getExistingAllInfo(int $id_j): array
    {
        return $this->getAllInfo($id_j)
            ?: throw new NotFoundException("L'événement $id_j n'a pas été trouvé");
    }

    public function addDocumentTypeLabels(array $journal_info): array
    {
        $documentType = $this->documentTypeFactory->getFluxDocumentType($journal_info['document_type']);
        $journal_info['document_type_libelle'] = $documentType->getName();
        $journal_info['action_libelle'] = $documentType->getAction()->getActionName($journal_info['action']);
        return $journal_info;
    }

    public function getTypeAsString(int $type): string
    {
        return JournalEventType::tryFrom($type)?->label() ?? '';
    }

    public function addTypeLabel(array $journal_info): array
    {
        $journal_info['type_string'] = $this->getTypeAsString((int)$journal_info['type']);
        return $journal_info;
    }

    /**
     * @throws S3Exception
     */
    private function getProof(int $id_j): string
    {
        try {
            return $this->storage->read($id_j . 'preuve.tsa');
        } catch (S3Exception $e) {
            if ($e->getAwsErrorCode() === 'NoSuchKey') {
                return '';
            }
            throw $e;
        }
    }
}
