<?php

declare(strict_types=1);

namespace Pastell\Service\Entite;

use EntiteSQL;
use Pastell\Validator\EntityValidator;
use UnrecoverableException;
use JournalAction;
use JournalEventType;
use Pastell\Service\Journal\JournalEntryService;

final class EntityUpdateService
{
    private const COLUMN_DENOMINATION = 'denomination';
    private const COLUMN_SIREN = 'siren';
    private const COLUMN_TYPE = 'type';
    private const COLUMN_ENTITE_MERE = 'entite_mere';
    private const COLUMN_CENTRE_DE_GESTION = 'centre_de_gestion';

    public function __construct(
        private readonly EntiteSQL $entiteSQL,
        private readonly JournalEntryService $journalEntryService,
        private readonly EntityValidator $validator,
        private readonly EntityHierarchyService $entityHierarchyService,
    ) {
    }

    /**
     * @throws UnrecoverableException
     */
    public function update(
        int $entityId,
        string $name,
        string $siren,
        ?string $type = null,
        int $parent = 0,
        int $cdg = 0
    ): void {
        $type ??= EntityType::COLLECTIVITE->value;
        $this->validator->validate($name, $siren, $type, $parent, $cdg);

        $oldEntity = $this->entiteSQL->getInfo($entityId);
        $this->validator->checkEntiteMere((int)$oldEntity['entite_mere'], $parent);
        $this->entiteSQL->update($entityId, $name, $siren, $type, $parent, $cdg);

        $newEntity = $this->entiteSQL->getInfo($entityId);
        $infoToRetrieve = ['siren','denomination','type','entite_mere','centre_de_gestion'];

        $infoChanged = [];
        foreach ($infoToRetrieve as $key) {
            if ($oldEntity[$key] !== $newEntity[$key]) {
                $infoChanged[] = sprintf('%s : %s -> %s', $key, $oldEntity[$key], $newEntity[$key]);
            }
        }
        $infoChanged  = implode('; ', $infoChanged);

        $this->journalEntryService->add(
            JournalEventType::ENTITY_MODIFICATION,
            $entityId,
            JournalEntryService::NO_ID_D,
            JournalAction::MODIFIED->value,
            "Modification de l'entité $name ($entityId) : $infoChanged"
        );
        $this->entityHierarchyService->updateAncestors($entityId, $parent);
    }

    public function setActive(int $id_e, bool $active): void
    {
        $this->entiteSQL->setActive($id_e, $active);
    }

    /**
     * @throws UnrecoverableException
     */
    public function patch(array $entity_info, array $patch_data): void
    {
        // Values missing from $patch_data are kept, as well as the parent and the cdg when the new value is empty
        $type = $this->getPatchedValue($entity_info, $patch_data, self::COLUMN_TYPE);

        $this->update(
            (int)$entity_info['id_e'],
            (string)$this->getPatchedValue($entity_info, $patch_data, self::COLUMN_DENOMINATION),
            (string)$this->getPatchedValue($entity_info, $patch_data, self::COLUMN_SIREN),
            $type === null ? null : (string)$type,
            $this->getPatchedNonEmptyId($entity_info, $patch_data, self::COLUMN_ENTITE_MERE),
            $this->getPatchedNonEmptyId($entity_info, $patch_data, self::COLUMN_CENTRE_DE_GESTION),
        );
    }

    public function getParentAfterPatch(array $entity_info, array $patch_data): int
    {
        return $this->getPatchedNonEmptyId($entity_info, $patch_data, self::COLUMN_ENTITE_MERE);
    }

    private function getPatchedValue(array $entity_info, array $patch_data, string $column): mixed
    {
        if (array_key_exists($column, $patch_data)) {
            return $patch_data[$column];
        }
        return $entity_info[$column];
    }

    private function getPatchedNonEmptyId(array $entity_info, array $patch_data, string $column): int
    {
        $patched_id = (int)$this->getPatchedValue($entity_info, $patch_data, $column);
        if ($patched_id !== 0) {
            return $patched_id;
        }
        return (int)$entity_info[$column];
    }
}
