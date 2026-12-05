<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();
/** External MySQL/MariaDB analytics sink using PDO_MYSQL and idempotent inserts. */
class mysql_adapter implements adapter {
    private function connection(): \PDO {
        $dsn = (string)get_config('local_coursepulse', 'endpoint');
        if (strpos($dsn, 'mysql:') !== 0) { throw new \moodle_exception('invalidmysqldsn', 'local_coursepulse'); }
        if (!extension_loaded('pdo_mysql')) { throw new \moodle_exception('missingpdomysql', 'local_coursepulse'); }
        $ca = (string)get_config('local_coursepulse', 'sslca');
        if ($ca === '' || !is_readable($ca) || !defined('PDO::MYSQL_ATTR_SSL_CA') || !defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) { throw new \moodle_exception('mysqlsslrequired', 'local_coursepulse'); }
        $options = [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_EMULATE_PREPARES => false, \PDO::MYSQL_ATTR_SSL_CA => $ca, \PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true];
        return new \PDO($dsn, get_config('local_coursepulse', 'dbuser'), get_config('local_coursepulse', 'dbpass'), $options);
    }
    public function write(array $events): void {
        $pdo = $this->connection();
        $pdo->exec("CREATE TABLE IF NOT EXISTS coursepulse_events (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, eventkey CHAR(64) NOT NULL UNIQUE, eventname VARCHAR(255) NOT NULL, component VARCHAR(100) NOT NULL, courseid BIGINT NOT NULL, userid VARCHAR(128) NOT NULL, eventtime BIGINT NOT NULL, payload LONGTEXT NOT NULL, INDEX course_time_idx (courseid,eventtime)) ENGINE=InnoDB");
        $stmt = $pdo->prepare('INSERT INTO coursepulse_events (eventkey,eventname,component,courseid,userid,eventtime,payload) VALUES (:eventkey,:eventname,:component,:courseid,:userid,:eventtime,:payload) ON DUPLICATE KEY UPDATE eventkey = VALUES(eventkey)');
        $pdo->beginTransaction();
        try { foreach ($events as $e) { $stmt->execute([':eventkey'=>$e['eventkey'],':eventname'=>$e['eventname'],':component'=>$e['component'],':courseid'=>$e['courseid'],':userid'=>(string)$e['userid'],':eventtime'=>$e['eventtime'],':payload'=>json_encode($e, JSON_UNESCAPED_SLASHES)]); } $pdo->commit(); }
        catch (\Throwable $e) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $e; }
    }
    public function healthcheck(): array { $pdo = $this->connection(); return ['ok' => (int)$pdo->query('SELECT 1')->fetchColumn() === 1, 'backend' => 'mysql/mariadb']; }
}
