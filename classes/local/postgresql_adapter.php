<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();
/** Direct PostgreSQL analytics sink; the event key provides at-least-once retry safety. */
class postgresql_adapter implements adapter {
    private function connection(): \PDO {
        $dsn = (string)get_config('local_coursepulse', 'endpoint');
        if (!$dsn) { throw new \moodle_exception('postgresdsnmissing', 'local_coursepulse'); }
        if (strpos($dsn, 'pgsql:') !== 0) { throw new \moodle_exception('invalidpostgresdsn', 'local_coursepulse'); }
        if (stripos($dsn, 'sslmode=verify-full') === false) { throw new \moodle_exception('postgresverifyfullrequired', 'local_coursepulse'); }
        if (!extension_loaded('pdo_pgsql')) { throw new \moodle_exception('missingpdopgsql', 'local_coursepulse'); }
        $pdo = new \PDO($dsn, get_config('local_coursepulse', 'dbuser'), get_config('local_coursepulse', 'dbpass'), [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_EMULATE_PREPARES => false]);
        $pdo->exec("CREATE TABLE IF NOT EXISTS coursepulse_events (id BIGSERIAL PRIMARY KEY, eventkey CHAR(64) NOT NULL UNIQUE, eventname VARCHAR(255) NOT NULL, component VARCHAR(100) NOT NULL, courseid BIGINT NOT NULL, userid TEXT NOT NULL, eventtime BIGINT NOT NULL, payload JSONB NOT NULL)");
        return $pdo;
    }
    public function write(array $events): void {
        $pdo = $this->connection();
        $stmt = $pdo->prepare('INSERT INTO coursepulse_events (eventkey,eventname,component,courseid,userid,eventtime,payload) VALUES (:eventkey,:eventname,:component,:courseid,:userid,:eventtime,CAST(:payload AS JSONB)) ON CONFLICT (eventkey) DO NOTHING');
        $pdo->beginTransaction();
        try { foreach ($events as $e) { $stmt->execute([':eventkey' => $e['eventkey'], ':eventname' => $e['eventname'], ':component' => $e['component'], ':courseid' => $e['courseid'], ':userid' => (string)$e['userid'], ':eventtime' => $e['eventtime'], ':payload' => json_encode($e, JSON_UNESCAPED_SLASHES)]); } $pdo->commit(); }
        catch (\Throwable $e) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $e; }
    }
    public function healthcheck(): array { $pdo = $this->connection(); return ['ok' => (int)$pdo->query('SELECT 1')->fetchColumn() === 1, 'backend' => 'postgresql']; }
}
