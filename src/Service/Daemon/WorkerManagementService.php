<?php

declare(strict_types=1);

namespace Pastell\Service\Daemon;

use WorkerObject;
use WorkerSQL;

final class WorkerManagementService
{
    private const KILLED_MESSAGE = 'Processus tué manuellement';

    public function __construct(
        private readonly WorkerSQL $workerSQL,
    ) {
    }

    public function getWorker(int $workerId): ?WorkerObject
    {
        return $this->workerSQL->getWorker($workerId);
    }

    public function countActive(): int
    {
        return $this->workerSQL->getNbActif();
    }

    public function countActiveForDaemon(int $daemonId): int
    {
        return $this->workerSQL->getNbActifForDaemon($daemonId);
    }

    public function cleanAll(): void
    {
        $this->workerSQL->menageAll();
    }

    public function markAsKilled(int $id_worker): void
    {
        $this->workerSQL->error($id_worker, self::KILLED_MESSAGE);
    }
}
