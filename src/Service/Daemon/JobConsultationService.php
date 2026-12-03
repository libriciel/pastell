<?php

declare(strict_types=1);

namespace Pastell\Service\Daemon;

use JobQueueSQL;
use WorkerSQL;

final class JobConsultationService
{
    private const DEFAULT_JOB_LIST_LIMIT = 20;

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

    public function getJobsForConnecteur(int $id_ce): array
    {
        return $this->workerSQL->getJobListWithWorkerForConnecteur($id_ce);
    }

    public function getJobList(int $offset = 0, int $limit = self::DEFAULT_JOB_LIST_LIMIT, string $filter = ''): array
    {
        return $this->workerSQL->getJobListWithWorker($offset, $limit, $filter);
    }

    public function countJobs(string $filter): int
    {
        return (int)$this->workerSQL->getNbJob($filter);
    }

    public function countActiveWorkers(): int
    {
        return (int)$this->workerSQL->getNbActif();
    }

    public function getWorkerInfo(int $id_worker): ?array
    {
        return $this->workerSQL->getInfo($id_worker) ?: null;
    }
}
