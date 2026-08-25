<?php
/**
 * 後端 Scenario 測試入口。
 *
 * 用法：
 *   docker compose exec -T legacy-web php tests/run.php --smoke
 *   docker compose exec -T legacy-web php tests/run.php --grep US-1
 *   docker compose exec -T legacy-web php tests/run.php --grep S-1-1
 *
 * 環境建立階段僅提供 smoke；Scenario 測檔由後續 TDD 補上。
 */

$root = dirname(__DIR__);
require_once $root . '/app/config/bootstrap.php';

$options = array(
    'smoke' => false,
    'grep' => null,
    'backend_contract' => false,
);
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--smoke') {
        $options['smoke'] = true;
        continue;
    }
    if ($arg === '--backend-contract') {
        $options['backend_contract'] = true;
        continue;
    }
    if (strpos($arg, '--grep=') === 0) {
        $options['grep'] = substr($arg, 7);
        continue;
    }
    if ($arg === '--grep') {
        continue;
    }
    if ($options['grep'] === null && strpos($arg, '--') !== 0) {
        // previous token was --grep
        $options['grep'] = $arg;
    }
}
// Fix --grep VALUE form
for ($i = 1; $i < count($argv); $i++) {
    if ($argv[$i] === '--grep' && isset($argv[$i + 1])) {
        $options['grep'] = $argv[$i + 1];
    }
}

$evidencePath = $root . '/tests/test-results/api-contract-backend.json';
$evidenceDir = dirname($evidencePath);
if (!is_dir($evidenceDir)) {
    mkdir($evidenceDir, 0777, true);
}

$commandLine = 'docker compose exec -T legacy-web php tests/run.php'
    . ($options['smoke'] ? ' --smoke' : '')
    . ($options['grep'] ? ' --grep ' . $options['grep'] : '')
    . ' --backend-contract';

$evidence = array(
    'version' => 1,
    'source' => 'backend-contract',
    'producer' => array(
        'command' => $commandLine,
        'generated_at' => date('c'),
    ),
    'records' => array(),
);

$failures = 0;
$ran = 0;

function hrm_test_assert($condition, $message)
{
    global $failures;
    if (!$condition) {
        $failures++;
        echo "FAIL: {$message}\n";
        return false;
    }
    echo "PASS: {$message}\n";
    return true;
}

function hrm_http_json($method, $path, $body = null)
{
    $url = 'http://127.0.0.1' . $path;
    $headers = "Content-Type: application/json\r\nAccept: application/json\r\n";
    $content = null;
    if ($body !== null) {
        $content = json_encode($body);
    }
    $context = stream_context_create(array(
        'http' => array(
            'method' => $method,
            'header' => $headers,
            'content' => $content,
            'ignore_errors' => true,
            'timeout' => 10,
        ),
    ));
    $raw = @file_get_contents($url, false, $context);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }
    $decoded = null;
    if (is_string($raw) && $raw !== '') {
        $decoded = json_decode($raw, true);
    }
    return array(
        'status' => $status,
        'raw' => $raw,
        'json' => $decoded,
        'headers' => isset($http_response_header) ? $http_response_header : array(),
    );
}

function hrm_record_contract(&$evidence, $contractId, $scenarioId, $method, $path, $status, $request, $response)
{
    $evidence['records'] = array_values(array_filter(
        $evidence['records'],
        function ($record) use ($contractId, $scenarioId) {
            return $record['contract_id'] !== $contractId
                || $record['scenario_id'] === $scenarioId;
        }
    ));
    $evidence['records'][] = array(
        'contract_id' => $contractId,
        'scenario_id' => $scenarioId,
        'method' => $method,
        'path' => $path,
        'status' => $status,
        'request' => $request,
        'response' => $response,
    );
}

if ($options['smoke']) {
    $ran++;
    $health = @file_get_contents('http://127.0.0.1/health');
    hrm_test_assert($health === 'ok', 'GET /health returns ok');

    $pdo = Database::connection();
    $version = (string) $pdo->query('SELECT version FROM schema_metadata WHERE singleton = 1')->fetchColumn();
    hrm_test_assert($version === '2', 'schema_metadata.version is 2');

    $countCompanies = (int) $pdo->query('SELECT COUNT(*) FROM companies')->fetchColumn();
    hrm_test_assert($countCompanies >= 1, 'companies seeded');

    $countRates = (int) $pdo->query('SELECT COUNT(*) FROM employee_hourly_rate_versions')->fetchColumn();
    hrm_test_assert($countRates >= 1, 'employee_hourly_rate_versions baseline present');

    $home = @file_get_contents('http://127.0.0.1/');
    hrm_test_assert(is_string($home) && $home !== '' && strpos($home, '系統暫時無法使用') === false, 'home page loads');
} else {
    $pattern = $options['grep'];
    $scenarioDir = $root . '/tests/scenarios';
    $files = glob($scenarioDir . '/*.php');
    sort($files);
    foreach ($files as $file) {
        $base = basename($file, '.php');
        if ($pattern !== null && $pattern !== '' && strpos($base, $pattern) === false && strpos($file, $pattern) === false) {
            // Also allow US-n matching files named S-n-*
            $usMatch = preg_match('/^US-(\d+)$/', $pattern, $um);
            $sMatch = preg_match('/S-(\d+)-/', $base, $sm);
            if (!($usMatch && $sMatch && $um[1] === $sm[1])) {
                continue;
            }
        }
        $ran++;
        echo "=== {$base} ===\n";
        $beforeFailures = $failures;
        require $file;
        if ($failures === $beforeFailures) {
            echo "OK {$base}\n";
        }
    }
    if ($ran === 0) {
        echo "NO TESTS MATCHED\n";
        if ($pattern !== null) {
            // Matching none is not a hard fail for empty harness during early env;
            // Scenario agents will add files.
            $failures = 0;
        }
    }
}

$evidence['producer']['generated_at'] = date('c');
file_put_contents($evidencePath, json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");

echo "ran={$ran} failures={$failures} evidence={$evidencePath}\n";
exit($failures > 0 ? 1 : 0);
