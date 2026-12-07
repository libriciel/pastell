<?php

declare(strict_types=1);

namespace Pastell\Service\Daemon;

use WorkerSQL;

final class WorkerManagementService
{
    private const KILLED_MESSAGE = 'Processus tué manuellement';

    public function __construct(
        private readonly WorkerSQL $workerSQL,
    ) {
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
