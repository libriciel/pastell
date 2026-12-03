<?php

declare(strict_types=1);

namespace Pastell\Service\Daemon;

use JobQueueSQL;
use WorkerSQL;

final class JobConsultationService
{
    public function __construct(
        private readonly WorkerSQL $workerSQL,
        private readonly JobQueueSQL $jobQueueSQL,
    ) {
    }

    public function getJobsForDocument(int $id_e, string $id_d): array
    {
        return $this->workerSQL->getJobListWithWorkerForDocument($id_e, $id_d);
    }

    public function getNbLockSinceOneHour(): int
    {
        return (int)$this->jobQueueSQL->getNbLockSinceOneHour();
    }
}
