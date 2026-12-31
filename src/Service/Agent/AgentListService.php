<?php

declare(strict_types=1);

namespace Pastell\Service\Agent;

use AgentSQL;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Entite\RootEntity;

final class AgentListService
{
    public function __construct(
        private readonly AgentSQL $agentSQL,
        private readonly EntityInfoService $entityInfoService,
    ) {
    }

    public function count(int $id_e, string $search): int
    {
        if ($id_e === RootEntity::ID_E) {
            return (int)$this->agentSQL->getNbAllAgent($search);
        }
        return (int)$this->agentSQL->getNbAgent($this->getSiren($id_e), $search);
    }

    public function getList(int $id_e, string $search, int $offset): array
    {
        if ($id_e === RootEntity::ID_E) {
            return $this->agentSQL->getAllAgent($search, $offset);
        }
        return $this->agentSQL->getBySiren($this->getSiren($id_e), $offset, $search);
    }

    private function getSiren(int $id_e): string
    {
        $entity_info = $this->entityInfoService->getInfo($id_e);
        return (string)($entity_info['siren'] ?? '');
    }
}
