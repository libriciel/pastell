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
        $worker_info = $workerSQL->getInfo($id_worker);
        self::assertSame(1, (int)$worker_info['termine']);
        self::assertSame('Processus tué manuellement', $worker_info['message']);

        $workerManagementService->cleanAll();
        self::assertFalse($workerSQL->getInfo($id_worker));
    }
}
