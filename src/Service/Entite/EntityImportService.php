<?php

declare(strict_types=1);

namespace Pastell\Service\Entite;

use CSV;
use UnrecoverableException;

final class EntityImportService
{
    private const CSV_DELIMITER = ',';
    private const COLUMN_DENOMINATION = 0;
    private const COLUMN_SIREN = 1;

    public function __construct(
        private readonly CSV $csv,
        private readonly EntityCreationService $entityCreationService,
    ) {
    }

    /**
     * @throws UnrecoverableException
     */
    public function import(string $file_path, int $parent_id_e, int $cdg_id_e): int
    {
        $nb_entity = 0;
        foreach ($this->csv->get($file_path, self::CSV_DELIMITER) as $entity_data) {
            if (!isset($entity_data[self::COLUMN_DENOMINATION])) {
                throw new UnrecoverableException('Le format du fichier csv est incorrect.');
            }
            $this->entityCreationService->create(
                $entity_data[self::COLUMN_DENOMINATION],
                $entity_data[self::COLUMN_SIREN] ?? '',
                EntityType::COLLECTIVITE->value,
                $parent_id_e,
                $cdg_id_e,
            );
            $nb_entity++;
        }
        return $nb_entity;
    }
}
