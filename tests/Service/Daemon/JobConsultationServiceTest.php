<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Daemon;

use JobQueueSQL;
use Pastell\Service\Daemon\JobConsultationService;
use PastellTestCase;
use SQLQuery;
use WorkerSQL;

final class JobConsultationServiceTest extends PastellTestCase
{
    public function testGetJobsForDocument(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $jobConsultationService = $this->getObjectInstancier()->getInstance(JobConsultationService::class);
        self::assertCount(0, $jobConsultationService->getJobsForDocument(self::ID_E_COL, $id_d));

        $this->triggerActionOnDocument($id_d, 'action-auto');

        $job_list = $jobConsultationService->getJobsForDocument(self::ID_E_COL, $id_d);
        self::assertCount(1, $job_list);
        self::assertSame($id_d, $job_list[0]['id_d']);
    }

    public function testNbLockSinceOneHour(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $this->triggerActionOnDocument($id_d, 'action-auto');
        $jobConsultationService = $this->getObjectInstancier()->getInstance(JobConsultationService::class);
        $id_job = (int)$jobConsultationService->getJobsForDocument(self::ID_E_COL, $id_d)[0]['id_job'];

        $this->getObjectInstancier()->getInstance(JobQueueSQL::class)->lock($id_job);

        $this->setLockSince($id_job, date('Y-m-d H:i:s'));
        self::assertSame(0, $jobConsultationService->getNbLockSinceOneHour());

        $this->setLockSince($id_job, date('Y-m-d H:i:s', strtotime('-2 hours')));
        self::assertSame(1, $jobConsultationService->getNbLockSinceOneHour());
    }

    private function setLockSince(int $id_job, string $lock_since): void
    {
        $sql = <<<SQL
UPDATE job_queue SET lock_since = ? WHERE id_job = ?
SQL;
        $this->getObjectInstancier()->getInstance(SQLQuery::class)->query($sql, $lock_since, $id_job);
    }

    public function testJobAndWorkerCounters(): void
    {
        $jobConsultationService = $this->getObjectInstancier()->getInstance(JobConsultationService::class);
        self::assertSame(0, $jobConsultationService->countJobs(''));
        self::assertSame([], $jobConsultationService->getJobList());
        self::assertSame([], $jobConsultationService->getJobsForConnecteur(1));

        $id_d = $this->createDocument('test')['id_d'];
        $this->triggerActionOnDocument($id_d, 'action-auto');
        self::assertSame(1, $jobConsultationService->countJobs(''));
        self::assertCount(1, $jobConsultationService->getJobList());

        self::assertSame(0, $jobConsultationService->countActiveWorkers());
        $id_worker = (int)$this->getObjectInstancier()->getInstance(WorkerSQL::class)->create(42);
        self::assertSame(1, $jobConsultationService->countActiveWorkers());
        self::assertSame(42, (int)$jobConsultationService->getWorkerInfo($id_worker)['pid']);
        self::assertNull($jobConsultationService->getWorkerInfo(999));
    }
}
