<?php

class JobQueueSQLTest extends PastellTestCase
{
    public const ID_D = 'foo';
    private JobQueueSQL $jobQueueSQL;
    private WorkerSQL $workerSQL;

    /**
     * @var Job
     */
    private $job;

    protected function setUp(): void
    {
        parent::setUp();
        $this->jobQueueSQL = $this->getObjectInstancier()->getInstance(JobQueueSQL::class);
        $this->workerSQL = $this->getObjectInstancier()->getInstance(WorkerSQL::class);
        $this->job = new Job();
    }

    /**
     * @throws Exception
     */
    private function getNewJob(): Job
    {
        $job = new Job();
        $job->type = Job::TYPE_DOCUMENT;
        $job->etat_cible = 'cible';
        $job->etat_source = 'source';
        return $job;
    }

    /**
     * @throws Exception
     */
    public function testAddJobNoCible(): void
    {
        $id_job = $this->jobQueueSQL->insert($this->getNewJob());
        static::assertNotSame(0, $id_job);
    }

    /**
     * @throws Exception
     */
    public function testAddJob(): void
    {
        $job = $this->getNewJob();
        $job->id_verrou = 'VERROU';
        $id_job = $this->jobQueueSQL->insert($job);
        $job_result = $this->jobQueueSQL->getJob($id_job);
        static::assertSame('VERROU', $job_result->id_verrou);
    }

    /**
     * @throws Exception
     */
    public function testDeleteJobAlsoClearsWorker(): void
    {
        $this->job->type = Job::TYPE_DOCUMENT;
        $this->job->etat_cible = 'cible';
        $this->job->etat_source = 'source';
        $id_job = $this->jobQueueSQL->insert($this->job);

        $workerSQL = new WorkerSQL(self::getSQLQuery());
        $id_worker = $workerSQL->create(1234);
        $workerSQL->attachJob($id_worker, $id_job);

        $this->jobQueueSQL->deleteJob($id_job);
        $this->assertNull($workerSQL->getWorker($id_worker));
    }

    /**
     * @throws Exception
     */
    public function testDeleteDocument(): void
    {
        $job = $this->getNewJob();
        $job->id_e = PastellTestCase::ID_E_COL;
        $job->id_d = self::ID_D;
        $id_job = $this->jobQueueSQL->insert($job);
        static::assertNotEmpty($id_job);
        static::assertEquals(
            $id_job,
            $this->jobQueueSQL->getJobIdForDocument(
                PastellTestCase::ID_E_COL,
                self::ID_D
            )
        );
        $this->jobQueueSQL->deleteDocument(
            PastellTestCase::ID_E_COL,
            self::ID_D
        );
        static::assertFalse(
            $this->jobQueueSQL->getJobIdForDocument(
                PastellTestCase::ID_E_COL,
                self::ID_D
            )
        );
    }

    /**
     * @throws Exception
     */
    public function testGetJobsByDaemon(): void
    {
        static::assertCount(0, $this->jobQueueSQL->getJobsByDaemon(DaemonSQL::GLOBAL_DAEMON));
        $job = $this->getNewJob();
        $job->id_daemon = DaemonSQL::GLOBAL_DAEMON;
        $this->jobQueueSQL->insert($job);
        static::assertCount(1, $this->jobQueueSQL->getJobsByDaemon(DaemonSQL::GLOBAL_DAEMON));
    }

    /**
     * @throws Exception
     */
    public function testUpdateDaemon(): void
    {
        $job = $this->getNewJob();
        $job->id_daemon = DaemonSQL::GLOBAL_DAEMON;
        $job_id = $this->jobQueueSQL->insert($job);
        static::assertCount(1, $this->jobQueueSQL->getJobsByDaemon(DaemonSQL::GLOBAL_DAEMON));
        $this->jobQueueSQL->updateDaemon((int)$job_id, 2);
        static::assertCount(0, $this->jobQueueSQL->getJobsByDaemon(DaemonSQL::GLOBAL_DAEMON));
    }

    /**
     * @throws Exception
     */
    public function testGetAllJobs(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $job = $this->getNewJob();
            $this->jobQueueSQL->insert($job);
        }
        $job_list = $this->jobQueueSQL->getAllJobs();
        static::assertCount(10, $job_list);
        $job_list = $this->jobQueueSQL->getAllJobs(1);
        static::assertCount(9, $job_list);
        $job_list = $this->jobQueueSQL->getAllJobs(0, 3);
        static::assertCount(3, $job_list);
        $job_list = $this->jobQueueSQL->getAllJobs(9, 3);
        static::assertCount(1, $job_list);
    }

    /**
     * @throws Exception
     */
    public function testGetJobsForConnector(): void
    {
        $job = $this->getNewJob();
        $job->id_ce = 1;
        $this->jobQueueSQL->insert($job);
        static::assertCount(1, $this->jobQueueSQL->getJobsForConnector(1));
    }

    /**
     * @throws Exception
     */
    public function testGetJobsForDocument(): void
    {
        $job = $this->getNewJob();
        $job->id_d = '12345ABC';
        $this->jobQueueSQL->insert($job);
        static::assertCount(1, $this->jobQueueSQL->getJobsForDocument('12345ABC'));
    }

    /**
     * @throws Exception
     */
    public function testGetWorkerFromJob(): void
    {
        $job_id = $this->jobQueueSQL->insert($this->getNewJob());
        $worker_id = $this->workerSQL->create('0');
        $this->workerSQL->attachJob($worker_id, $job_id);

        $worker = $this->workerSQL->getWorker($worker_id);
        $job_result = $this->jobQueueSQL->getJob($job_id);
        static::assertEquals($worker, $job_result->worker);
    }

    public function testInsert(): void
    {
        $this->job->type = Job::TYPE_CONNECTEUR;
        $this->job->id_e = PastellTestCase::ID_E_COL;
        $this->job->id_ce = 13;
        $this->job->etat_source = 'source';
        $this->job->etat_cible = 'cible';
        $this->job->id_verrou = 'VERROU';
        $this->job->id_daemon = DaemonSQL::GLOBAL_DAEMON;

        $id_job = $this->jobQueueSQL->insert($this->job);

        $job = $this->jobQueueSQL->getJob($id_job);
        static::assertSame($id_job, (int)$job->id_job);
        static::assertSame(Job::TYPE_CONNECTEUR, (int)$job->type);
        static::assertSame(13, (int)$job->id_ce);
        static::assertSame('cible', $job->etat_cible);
        static::assertSame('VERROU', $job->id_verrou);
        static::assertSame(DaemonSQL::GLOBAL_DAEMON, (int)$job->id_daemon);
    }

    public function testGetStatInfo(): void
    {
        $id_job = $this->insertLateJob();
        $this->insertLateJob();
        $this->jobQueueSQL->lock($id_job);

        $stat_info = $this->jobQueueSQL->getStatInfo();
        static::assertSame(2, $stat_info['nb_job']);
        static::assertSame(1, $stat_info['nb_lock']);
        static::assertSame(1, $stat_info['nb_wait']);
        static::assertSame(0, $stat_info['nb_lock_one_hour']);

        $sql = <<<SQL
UPDATE job_queue SET lock_since = ? WHERE id_job = ?
SQL;
        self::getSQLQuery()->query(
            $sql,
            date('Y-m-d H:i:s', strtotime('-2 hours')),
            $id_job
        );
        static::assertSame(1, $this->jobQueueSQL->getNbLockSinceOneHour());
    }

    public function testGetMaxLastTry(): void
    {
        static::assertNull($this->jobQueueSQL->getMaxLastTryOneHourLate(DaemonSQL::GLOBAL_DAEMON));

        $job = $this->jobQueueSQL->getJob($this->insertLateJob());
        $job->nb_try = 1;
        $job->last_try = date('Y-m-d H:i:s', strtotime('-3 hours'));
        $this->jobQueueSQL->updateJob($job);

        static::assertSame(
            $job->last_try,
            $this->jobQueueSQL->getMaxLastTryOneHourLate(DaemonSQL::GLOBAL_DAEMON)
        );
    }

    private function insertLateJob(): int
    {
        $job = $this->getNewJob();
        $job->next_try = date('Y-m-d H:i:s', strtotime('-2 hours'));
        $job->id_daemon = DaemonSQL::GLOBAL_DAEMON;
        return $this->jobQueueSQL->insert($job);
    }
}
