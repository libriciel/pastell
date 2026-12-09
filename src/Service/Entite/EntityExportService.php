<?php

declare(strict_types=1);

namespace Pastell\Service\Entite;

final class EntityExportService
{
    private const CSV_HEADER = [
        'ID_E',
        'SIREN',
        'DENOMINATION',
        'TYPE',
        'DATE INSCRIPTION',
        'ACTIVE',
        'CENTRE DE GESTION',
    ];

    public function __construct(
        private readonly EntityHierarchyService $entityHierarchyService,
    ) {
    }

    public function getChildrenCsvLines(int $id_e): array
    {
        $csv_lines = [self::CSV_HEADER];
        foreach ($this->entityHierarchyService->getChildren($id_e) as $entity_info) {
            $csv_lines[] = [
                $entity_info['id_e'],
                $entity_info['siren'],
                $entity_info['denomination'],
                $entity_info['type'],
                $entity_info['date_inscription'],
                $entity_info['is_active'],
                $entity_info['centre_de_gestion'],
            ];
        }
        return $csv_lines;
    }
}
