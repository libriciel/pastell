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
}
