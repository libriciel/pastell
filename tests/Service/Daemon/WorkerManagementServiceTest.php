<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Daemon;

use Pastell\Service\Daemon\WorkerManagementService;
use PastellTestCase;
use WorkerSQL;

final class WorkerManagementServiceTest extends PastellTestCase
{
    public function testKillThenClean(): void
    {
        $workerSQL = $this->getObjectInstancier()->getInstance(WorkerSQL::class);
        $workerManagementService = $this->getObjectInstancier()->getInstance(WorkerManagementService::class);
        $id_worker = (int)$workerSQL->create(42);

        $workerManagementService->markAsKilled($id_worker);
        $worker = $workerSQL->getWorker($id_worker);
        self::assertSame(1, (int)$worker->termine);
        self::assertSame('Processus tué manuellement', $worker->message);

        $workerManagementService->cleanAll();
        self::assertNull($workerSQL->getWorker($id_worker));
    }
}
