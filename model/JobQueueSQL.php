<?php

use Pastell\Configuration\JobStatus;
use Pastell\Model\Daemon\JobAdvancedFilters;
use Pastell\Model\Daemon\JobSort;
use Pastell\Service\Entite\EntityInfoService;

class JobQueueSQL extends SQL
{
    /** Cible l'absence de file (id_verrou vide) dans la recherche avancée de jobs */
    public const string VERROU_NONE = '__none__';

    public function __construct(
        SQLQuery $sqlQuery,
        private readonly WorkerSQL $workerSQL,
        private readonly DaemonSQL $daemonSQL,
        private readonly DocumentSQL $documentSQL,
        private readonly EntityInfoService $entityInfoService,
        private readonly ConnecteurEntiteSQL $connecteurSQL
    ) {
        parent::__construct($sqlQuery);
    }

    private function mapToJob(array $job_info): Job
    {
        $job = new Job();
        $job->id_e = $job_info['id_e'];
        $job->id_d = $job_info['id_d'];
        $job->id_u = $job_info['id_u'];
        $job->id_ce = $job_info['id_ce'];
        $job->etat_source = $job_info['etat_source'];
        $job->etat_cible = $job_info['etat_cible'];
        $job->type = $job_info['type'];
        $job->last_message = $job_info['last_message'];
        $job->job_status = JobStatus::from($job_info['job_status']);
        $job->lock_since = $job_info['lock_since'];
        $job->id_verrou = $job_info['id_verrou'];
        $job->nb_try = $job_info['nb_try'];
        $job->first_try = $job_info['first_try'];
        $job->last_try = $job_info['last_try'];
        $job->next_try = $job_info['next_try'];
        $job->id_job = $job_info['id_job'];
        $job->id_daemon = $job_info['id_daemon'];
        $job->daemon = $this->daemonSQL->getDaemon($job->id_daemon);
        $job->worker = $this->workerSQL->getRunningWorker($job->id_job);
        $job->entite_denomination = $this->entityInfoService->getDenomination((int)$job->id_e);
        if ($job->type === Job::TYPE_DOCUMENT) {
            $document_info = $this->documentSQL->getInfo($job->id_d);
            if ($document_info) {
                $job->document_titre = $document_info['titre'];
            }
        } elseif ($job->type === Job::TYPE_CONNECTEUR) {
            $connecteur_info = $this->connecteurSQL->getInfo($job->id_ce);
            if ($connecteur_info) {
                $job->connecteur_libelle = $connecteur_info['libelle'];
            }
        }
        return $job;
    }

    private function mapResultToJobList(array $result): array
    {
        $job_list = [];
        foreach ($result as $job_info) {
            $job_list[] = $this->mapToJob($job_info);
        }
        return $job_list;
    }

    public function deleteConnecteur(int|string $id_ce): void
    {
        if ($id_ce == 0) {
            return;
        }
        $this->deleteJobsWhere('job_queue.id_ce = ?', $id_ce);
    }

    public function deleteDocument(int|string $id_e, string $id_d): void
    {
        $this->deleteJobsWhere('job_queue.id_e = ? AND job_queue.id_d = ?', $id_e, $id_d);
    }

    public function deleteDocumentForAllEntities(string $id_d): void
    {
        $this->deleteJobsWhere('job_queue.id_d = ?', $id_d);
    }

    private function deleteJobsWhere(string $condition, int|string ...$values): void
    {
        $sql = <<<SQL
DELETE job_queue, worker
FROM job_queue
LEFT JOIN worker ON worker.id_job = job_queue.id_job AND worker.termine = 1
WHERE $condition
SQL;
        $this->query($sql, ...$values);
    }

    public function deleteJob(int|string $id_job): void
    {
        $this->deleteJobsWhere('job_queue.id_job = ?', (int) $id_job);
    }

    public function getJobIdForConnecteur($id_ce, $etat_source)
    {
        $sql = <<<SQL
SELECT id_job FROM job_queue WHERE id_ce = ? AND etat_source = ?
SQL;
        return $this->queryOne($sql, $id_ce, $etat_source);
    }

    public function getJobsForConnector(int $id_ce): array
    {
        $sql = <<<SQL
SELECT * FROM job_queue WHERE id_ce = ?
SQL;
        return $this->mapResultToJobList($this->query($sql, $id_ce));
    }

    public function getJobIdForDocument($id_e, $id_d)
    {
        $sql = <<<SQL
SELECT id_job FROM job_queue WHERE id_e = ? AND id_d = ?
SQL;
        return $this->queryOne($sql, $id_e, $id_d);
    }

    public function getJobsForDocument(string $id_d): array
    {
        $sql = <<<SQL
SELECT * FROM job_queue WHERE id_d = ?
SQL;
        return $this->mapResultToJobList($this->query($sql, $id_d));
    }

    public function getJobIdForDocumentAndAction(int $id_e, string $id_d, string $action)
    {
        $sql = <<<SQL
SELECT id_job FROM job_queue WHERE id_e = ? AND id_d = ? AND etat_cible = ?
SQL;
        return $this->queryOne($sql, $id_e, $id_d, $action);
    }

    /**
     * @param Job $job
     * @return string
     * @throws Exception
     * @deprecated 4.1.26 Use JobCreationService::create() instead
     */
    public function createJob(Job $job)
    {
        if (! $job->isTypeOK()) {
            throw new Exception("Type de job non pris en charge");
        }
        $sql = "INSERT INTO job_queue(type,id_e,id_d,id_u,etat_source,etat_cible,id_ce,id_verrou,next_try, id_daemon) VALUES (?,?,?,?,?,?,?,?,?,?)";
        $this->query($sql, $job->type, $job->id_e, $job->id_d, $job->id_u, $job->etat_source, $job->etat_cible, $job->id_ce, $job->id_verrou, $job->next_try, $job->id_daemon);
        $id_job = $this->lastInsertId();
        return $id_job;
    }

    public function insert(Job $job): int
    {
        $sql = <<<SQL
INSERT INTO job_queue (type, id_e, id_d, id_u, etat_source, etat_cible, id_ce, id_verrou, next_try, id_daemon)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
SQL;
        $this->query(
            $sql,
            $job->type,
            $job->id_e,
            $job->id_d,
            $job->id_u,
            $job->etat_source,
            $job->etat_cible,
            $job->id_ce,
            $job->id_verrou,
            $job->next_try,
            $job->id_daemon
        );
        return (int)$this->lastInsertId();
    }

    public function updateJob(Job $job)
    {
        $sql = <<<SQL
UPDATE job_queue
SET first_try = ?, last_try = ?, nb_try = ?, next_try = ?, last_message = ?, id_verrou = ?
WHERE id_job = ?
SQL;
        $this->query(
            $sql,
            $job->first_try,
            $job->last_try,
            $job->nb_try,
            $job->next_try,
            $job->getLastMessage(),
            $job->id_verrou,
            $job->id_job
        );
    }

    /**
     * @return Job|null
     */
    public function getJob($id_job)
    {
        $sql = <<<SQL
SELECT * FROM job_queue WHERE id_job = ?
SQL;
        $job_info = $this->queryOne($sql, $id_job);
        if (! $job_info) {
            return null;
        }
        return $this->mapToJob($job_info);
    }

    public function lock(int $id_job, JobStatus $state): void
    {
        $sql = <<<SQL
UPDATE job_queue
SET job_status = ?, lock_since = ?
WHERE id_job = ?
SQL;
        $this->query($sql, $state->value, $this->getNow(), $id_job);
    }

    public function lockByVerrouAndEtat($id_verrou, $etat_source, $etat_cible)
    {
        $sql = "UPDATE job_queue SET job_status=?,lock_since=? WHERE id_verrou=? AND etat_source=? AND etat_cible=?";
        $this->query($sql, JobStatus::SUSPENDED_BY_USER->value, $this->getNow(), $id_verrou, $etat_source, $etat_cible);
    }

    private const string RUNNING_WORKER_JOIN = ' LEFT JOIN (SELECT DISTINCT id_job FROM worker WHERE termine = 0)'
        . ' running_worker ON running_worker.id_job = job_queue.id_job';

    /**
     * @return int nombre de travaux réellement modifiés
     */
    public function lockAll(?int $id_daemon = null, ?JobAdvancedFilters $filters = null): int
    {
        return $this->updateAll(true, $id_daemon, $filters);
    }

    /**
     * @return int nombre de travaux réellement modifiés
     */
    public function unlockAll(?int $id_daemon = null, ?JobAdvancedFilters $filters = null): int
    {
        return $this->updateAll(false, $id_daemon, $filters);
    }

    private function updateAll(bool $lock, ?int $id_daemon, ?JobAdvancedFilters $filters): int
    {
        $setParams = $lock
            ? [JobStatus::SUSPENDED_BY_USER->value, $this->getNow()]
            : [JobStatus::WAITING->value];
        $set = $lock ? 'job_queue.job_status=?, job_queue.lock_since=?' : 'job_queue.job_status=?';
        $params = [];
        $where = $this->bulkEligibleCondition($lock, $params);
        if ($id_daemon !== null) {
            $where .= ' AND job_queue.id_daemon=?';
            $params[] = $id_daemon;
        }
        $this->appendAdvancedFilters($filters, $where, $params);
        $from = 'job_queue' . self::RUNNING_WORKER_JOIN;
        $nb = (int)$this->queryOne("SELECT COUNT(*) FROM $from WHERE $where", $params);
        if ($nb > 0) {
            $this->query("UPDATE $from SET $set WHERE $where", [...$setParams, ...$params]);
        }
        return $nb;
    }

    /**
     * @param array<int,mixed> $params
     */
    private function bulkEligibleCondition(bool $lock, array &$params): string
    {
        $statusList = array_column($lock ? JobStatus::bulkLockable() : JobStatus::bulkUnlockable(), 'value');
        $statusCondition = 'job_queue.job_status IN (' . implode(', ', array_fill(0, count($statusList), '?')) . ')';
        array_push($params, ...$statusList);
        if ($lock) {
            return "running_worker.id_job IS NULL AND $statusCondition";
        }
        $params[] = JobStatus::LAUNCHING->value;
        return "$statusCondition AND (running_worker.id_job IS NULL OR job_queue.job_status <> ?)";
    }

    public function unlock($id_job)
    {
        $sql = "UPDATE job_queue SET job_status=0 WHERE id_job=?";
        $this->query($sql, $id_job);
    }

    public function unlockByVerrouAndEtat($id_verrou, $etat_source, $etat_cible)
    {
        $sql = "UPDATE job_queue SET job_status=0 WHERE id_verrou=? AND etat_source=? AND etat_cible=?";
        $this->query($sql, $id_verrou, $etat_source, $etat_cible);
    }

    public function getStatInfo()
    {
        $sql = <<<SQL
SELECT count(*) FROM job_queue
SQL;
        $stat_info['nb_job'] = $this->queryOne($sql);

        $sql = <<<SQL
SELECT count(*) FROM job_queue WHERE job_status != 0
SQL;
        $stat_info['nb_lock'] = $this->queryOne($sql);

        $sql = <<<SQL
SELECT count(*)
FROM job_queue
WHERE next_try < ?
AND job_status = 0
SQL;
        $stat_info['nb_wait'] = $this->queryOne($sql, $this->getNow());

        $stat_info['nb_lock_one_hour'] = $this->getNbLockSinceOneHour();

        return $stat_info;
    }

    public function getStatInfoForDaemon(int $id_daemon): array
    {
        $sql = <<<SQL
SELECT count(*)
FROM job_queue
WHERE id_daemon = ?
SQL;
        $stat_info['nb_job'] = $this->queryOne($sql, $id_daemon);

        $sql = <<<SQL
SELECT count(*)
FROM job_queue
WHERE job_status != 0
AND id_daemon = ?
SQL;
        $stat_info['nb_lock'] = $this->queryOne($sql, $id_daemon);

        $sql = <<<SQL
SELECT count(*)
FROM job_queue
WHERE next_try < ?
AND job_status = 0
AND id_daemon = ?
SQL;
        $stat_info['nb_wait'] = $this->queryOne($sql, $this->getNow(), $id_daemon);

        $stat_info['nb_lock_one_hour'] = $this->getNbLockSinceOneHourForDaemon($id_daemon);

        return $stat_info;
    }

    private function getOneHourBefore(string $date): string
    {
        return date(Date::DATE_ISO, strtotime($date . ' -1 hour'));
    }

    public function getNbLockSinceOneHour(): ?int
    {
        $sql = <<<SQL
SELECT count(*) FROM job_queue WHERE job_status != ? AND lock_since < ?
SQL;
        return $this->queryOne($sql, JobStatus::WAITING->value, $this->getOneHourBefore($this->getNow()));
    }

    public function getNbLockSinceOneHourForDaemon(int $id_daemon): ?int
    {
        $sql = <<<SQL
SELECT count(*) FROM job_queue WHERE job_status != ? AND lock_since < ? AND id_daemon = ?
SQL;
        $one_hour_ago = $this->getOneHourBefore($this->getNow());
        return $this->queryOne($sql, JobStatus::WAITING->value, $one_hour_ago, $id_daemon);
    }

    public function getMaxLastTryOneHourLate(int $id_daemon): ?string
    {
        $last_hour = date('Y-m-d H:i:s', strtotime('-1hour'));
        $sql = 'SELECT MAX(last_try) FROM job_queue WHERE next_try < ? AND nb_try > 0 AND job_status=0 AND id_daemon = ?';
        return $this->queryOne($sql, [$last_hour, $id_daemon]);
    }

    public function getLateJobs(int $id_daemon): array
    {
        $last_hour = date('Y-m-d H:i:s', strtotime('-1 hour'));
        $sql = 'SELECT * FROM job_queue WHERE next_try < ? AND nb_try > 0 AND job_status=0 AND id_daemon = ? ORDER BY next_try DESC';
        $result = $this->query($sql, [$last_hour, $id_daemon]);
        return $this->mapResultToJobList($result);
    }

    /**
     * @deprecated 4.1.26 no longer used, to be deleted in 6.0.0
     */
    public function getJobLock()
    {
        $sql = "SELECT * FROM job_queue " .
                " WHERE job_status != 0" .
                " ORDER BY lock_since" .
                " LIMIT 20 ";
        return $this->query($sql);
    }

    public function hasDocumentJob($id_e, $id_d)
    {
        $sql = <<<SQL
SELECT count(*) FROM job_queue WHERE id_e = ? AND id_d = ?
SQL;
        return (bool)$this->queryOne($sql, $id_e, $id_d);
    }

    public function getCountJobByVerrouAndEtat()
    {
        $sql = "SELECT count(*) as count,sum(job_status != 0) as nb_lock, id_verrou,etat_source,etat_cible, max(last_try) as last_try, sum(next_try < ?) as nb_late FROM job_queue " .
            " GROUP BY id_verrou,etat_source,etat_cible ORDER BY count DESC,last_try ASC";
        return $this->query($sql, $this->getNow());
    }

    public function updateDaemon(int $job_id, int $id_daemon): void
    {
        $sql = <<<SQL
UPDATE job_queue SET id_daemon = ? WHERE id_job = ?
SQL;
        $this->query($sql, $id_daemon, $job_id);
    }

    /**
     * @return Job[]
     */
    public function getJobsByDaemon(int $id_daemon): array
    {
        $sql = <<<SQL
SELECT * FROM job_queue WHERE id_daemon = ? ORDER BY next_try DESC
SQL;
        return $this->mapResultToJobList($this->query($sql, $id_daemon));
    }

    /**
     * @return Job[]
     */
    public function getJobsByAncestor(int $id_e): array
    {
        $sql = <<<SQL
SELECT * FROM job_queue
JOIN entite_ancetre ON entite_ancetre.id_e = job_queue.id_e
WHERE entite_ancetre.id_e_ancetre = ?
SQL;
        return $this->mapResultToJobList($this->query($sql, $id_e));
    }

    /**
     * @return Job[]
     */
    public function getFilteredJobList(
        int $limit = 20,
        int $offset = 0,
        string $filtre = '',
        ?int $id_daemon = null,
        ?JobAdvancedFilters $advancedFilters = null,
        ?JobSort $sort = null
    ): array {
        $sql = 'SELECT *, job_queue.id_job as id_job
            FROM job_queue
            LEFT JOIN worker ON job_queue.id_job = worker.id_job AND worker.termine = 0
            WHERE 1=1';

        $params = [];
        if ($id_daemon !== null) {
            $sql .= ' AND job_queue.id_daemon = ?';
            $params[] = $id_daemon;
        }

        if ($filtre === 'actif') {
            $sql .= ' AND worker.termine = 0';
        }

        $this->appendAdvancedFilters($advancedFilters, $sql, $params);

        $sql .= $this->buildOrderByClause($sort);
        $sql .= " LIMIT $offset, $limit";

        return $this->mapResultToJobList($this->query($sql, $params));
    }

    private function buildOrderByClause(?JobSort $sort): string
    {
        if ($sort === null) {
            return ' ORDER BY job_queue.job_status, job_queue.next_try';
        }

        $direction = $sort->direction->sql();
        return " ORDER BY {$sort->column->sqlColumn()} $direction, job_queue.id_job $direction";
    }

    public function getNbJob($filtre, ?int $id_daemon = null, ?JobAdvancedFilters $advancedFilters = null): int
    {
        [$from, $params] = $this->buildNbJobFrom($filtre, $id_daemon, $advancedFilters);
        return $this->queryOne("SELECT count(*) $from", $params);
    }

    /**
     * @return array{count: int, lockable: int, unlockable: int}
     */
    public function getNbJobWithBulkUpdatable(JobAdvancedFilters $advancedFilters, ?int $id_daemon = null): array
    {
        [$from, $fromParams] = $this->buildNbJobFrom('', $id_daemon, $advancedFilters, self::RUNNING_WORKER_JOIN);
        $params = [];
        $select = sprintf(
            'SELECT COUNT(DISTINCT job_queue.id_job) AS count,'
            . ' COUNT(DISTINCT CASE WHEN %s THEN job_queue.id_job END) AS lockable,'
            . ' COUNT(DISTINCT CASE WHEN %s THEN job_queue.id_job END) AS unlockable',
            $this->bulkEligibleCondition(true, $params),
            $this->bulkEligibleCondition(false, $params)
        );
        $result = $this->queryOne("$select $from", [...$params, ...$fromParams]);
        return [
            'count' => (int)$result['count'],
            'lockable' => (int)$result['lockable'],
            'unlockable' => (int)$result['unlockable'],
        ];
    }

    /**
     * @return array{0: string, 1: array<int,mixed>}
     */
    private function buildNbJobFrom(
        $filtre,
        ?int $id_daemon,
        ?JobAdvancedFilters $advancedFilters,
        string $join = ''
    ): array {
        $sql = <<<SQL
FROM job_queue
LEFT JOIN worker ON job_queue.id_job = worker.id_job AND worker.termine = 0
SQL;
        $sql .= $join . ' WHERE 1=1';

        $params = [];
        if ($id_daemon !== null) {
            $sql .= ' AND job_queue.id_daemon = ?';
            $params[] = $id_daemon;
        }
        if ($filtre === 'actif') {
            $sql .= ' AND worker.termine = 0';
        }

        $this->appendAdvancedFilters($advancedFilters, $sql, $params);

        return [$sql, $params];
    }

    /**
     * @param array<int,mixed> $params
     */
    private function appendAdvancedFilters(?JobAdvancedFilters $filters, string &$sql, array &$params): void
    {
        if ($filters === null) {
            return;
        }

        $typeList = array_filter($filters->type, static fn ($v) => $v !== '');
        if ($typeList !== []) {
            $placeholders = implode(', ', array_fill(0, count($typeList), '?'));
            $sql .= " AND job_queue.type IN ($placeholders)";
            foreach ($typeList as $type) {
                $params[] = (int)$type;
            }
        }

        $statusList = array_filter($filters->job_status, static fn ($v) => $v !== '');
        if ($statusList !== []) {
            $placeholders = implode(', ', array_fill(0, count($statusList), '?'));
            $sql .= " AND job_queue.job_status IN ($placeholders)";
            foreach ($statusList as $status) {
                $params[] = (int)$status;
            }
        }

        $search_date = $filters->search_date !== '' ? $filters->search_date : $this->getNow();
        if ($filters->late !== '') {
            $sql .= ' AND job_queue.next_try < ?';
            $params[] = $search_date;
        }

        if ($filters->since_one_hour !== '') {
            $sql .= ' AND ((job_queue.job_status = ? AND job_queue.next_try < ?)'
                . ' OR (job_queue.job_status != ? AND job_queue.lock_since < ?))';
            $one_hour_ago = $this->getOneHourBefore($search_date);
            array_push($params, JobStatus::WAITING->value, $one_hour_ago, JobStatus::WAITING->value, $one_hour_ago);
        }

        if ($filters->id_e !== '') {
            if ($filters->include_children !== '') {
                $sql .= ' AND job_queue.id_e IN'
                    . ' (SELECT id_e FROM entite_ancetre WHERE id_e_ancetre = ?)';
            } else {
                $sql .= ' AND job_queue.id_e = ?';
            }
            $params[] = (int)$filters->id_e;
        }

        $verrouList = array_filter($filters->id_verrou, static fn ($v) => $v !== '');
        if ($verrouList !== []) {
            $conditions = [];
            $namedVerrou = [];
            $includeNone = false;
            foreach ($verrouList as $verrou) {
                if ($verrou === self::VERROU_NONE) {
                    $includeNone = true;
                } else {
                    $namedVerrou[] = $verrou;
                }
            }
            if ($namedVerrou !== []) {
                $placeholders = implode(', ', array_fill(0, count($namedVerrou), '?'));
                $conditions[] = "job_queue.id_verrou IN ($placeholders)";
                foreach ($namedVerrou as $verrou) {
                    $params[] = $verrou;
                }
            }
            if ($includeNone) {
                $conditions[] = "job_queue.id_verrou = ''";
            }
            $sql .= ' AND (' . implode(' OR ', $conditions) . ')';
        }
    }
}
