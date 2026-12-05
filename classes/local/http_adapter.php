<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();

/** HTTPS-only ingestion adapters. MongoDB and Kafka use institution-operated HTTPS gateways. */
class http_adapter implements adapter {
    private $kind;
    public function __construct(string $kind) { $this->kind = $kind; }
    private function request(string $url, string $body, string $contenttype = 'application/json'): array {
        if (!function_exists('curl_init')) { throw new \moodle_exception('missingcurl', 'local_coursepulse'); }
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: ' . $contenttype], CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_FOLLOWLOCATION => false]);
        $user = (string)get_config('local_coursepulse', 'dbuser');
        $pass = (string)get_config('local_coursepulse', 'dbpass');
        if ($user !== '') { curl_setopt($ch, CURLOPT_USERPWD, $user . ':' . $pass); }
        $response = curl_exec($ch); $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $error = curl_error($ch); curl_close($ch);
        if ($response === false || $status < 200 || $status >= 300) {
            throw new \moodle_exception('httpadapterfailed', 'local_coursepulse', '', $status . ' ' . $error . ' ' . substr((string)$response, 0, 300));
        }
        $decoded = json_decode((string)$response, true);
        if ($this->kind === 'opensearch' && is_array($decoded) && !empty($decoded['errors'])) {
            throw new \moodle_exception('httpadapterfailed', 'local_coursepulse', '', 'OpenSearch bulk response contains item failures');
        }
        return ['status' => $status, 'body' => $response];
    }
    public function write(array $events): void {
        $base = rtrim((string)get_config('local_coursepulse', 'endpoint'), '/');
        if (!$base || !preg_match('#^https://#i', $base)) { throw new \moodle_exception('httpsrequired', 'local_coursepulse'); }
        if ($this->kind === 'clickhouse') {
            $db = rawurlencode(get_config('local_coursepulse', 'dbname') ?: 'default'); $rows = '';
            foreach ($events as $e) { $rows .= json_encode($e, JSON_UNESCAPED_SLASHES) . "\n"; }
            $this->request($base . '/?query=' . rawurlencode('INSERT INTO coursepulse_events FORMAT JSONEachRow') . '&database=' . $db, $rows, 'application/x-ndjson');
        } else if ($this->kind === 'opensearch') {
            $body = '';
            foreach ($events as $e) { $meta = ['index' => ['_index' => 'coursepulse-events', '_id' => ($e['eventkey'] ?? hash('sha256', json_encode($e)))]]; $body .= json_encode($meta) . "\n"; $body .= json_encode($e, JSON_UNESCAPED_SLASHES) . "\n"; }
            $this->request($base . '/_bulk', $body, 'application/x-ndjson');
        } else if ($this->kind === 'kafka_rest') {
            $topic = rawurlencode(get_config('local_coursepulse', 'dbname') ?: 'coursepulse-events');
            $records = []; foreach ($events as $e) { $records[] = ['key' => ['eventkey' => ($e['eventkey'] ?? '')], 'value' => $e]; }
            $this->request($base . '/topics/' . $topic, json_encode(['records' => $records], JSON_UNESCAPED_SLASHES), 'application/vnd.kafka.json.v2+json');
        } else {
            $collection = rawurlencode(get_config('local_coursepulse', 'dbname') ?: 'coursepulse.events');
            $this->request($base . '/events/' . $collection, json_encode(['documents' => $events], JSON_UNESCAPED_SLASHES));
        }
    }
    public function healthcheck(): array {
        $base = rtrim((string)get_config('local_coursepulse', 'endpoint'), '/');
        if (!$base || !preg_match('#^https://#i', $base)) { return ['ok' => false, 'backend' => $this->kind, 'error' => 'HTTPS endpoint required']; }
        return ['ok' => true, 'backend' => $this->kind, 'note' => 'Configuration validated; live reachability is tested by an administrator-triggered diagnostic.'];
    }
}
