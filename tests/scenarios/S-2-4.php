<?php

// 001-overtime-correction / US-2 (預覽本筆差異後再正式確認變更)

$resetExit = 0;
passthru('php ' . escapeshellarg(dirname(__DIR__) . '/reset_and_seed.php'), $resetExit);
hrm_test_assert($resetExit === 0, 'S-2-4 fixture reset succeeds');

$before = hrm_http_json('GET', '/payrolls/correction/4');
hrm_test_assert($before['status'] === 200, 'S-2-4 correction GET before preview returns HTTP 200');

$pdo = Database::connection();
$beforeRecord = $pdo->query(
    'SELECT started_at, ended_at, break_minutes, updated_at
     FROM overtime_records
     WHERE id = 4'
)->fetch();
$beforeRateVersions = (int) $pdo->query(
    'SELECT COUNT(*) FROM employee_hourly_rate_versions'
)->fetchColumn();
$beforeRuleVersions = (int) $pdo->query(
    'SELECT COUNT(*) FROM company_payroll_rule_versions'
)->fetchColumn();
$beforeCorrections = (int) $pdo->query(
    'SELECT COUNT(*) FROM overtime_corrections'
)->fetchColumn();

$previewRequest = array(
    'started_at' => '18:10',
    'ended_at' => '20:00',
    'break_minutes' => 10,
    'hourly_rate' => 260,
    'billing_unit_minutes' => 20,
    'remainder_policy' => 'ceil',
    'effective_from' => '2026-08-01',
    'reason' => '僅預覽後離開且不得永久生效',
);
$preview = hrm_http_json('POST', '/payrolls/correction_preview/4', $previewRequest);
hrm_test_assert($preview['status'] === 200, 'S-2-4 preview returns HTTP 200');
$token = isset($preview['json']['token']) ? $preview['json']['token'] : '';

$draftStatement = $pdo->prepare(
    'SELECT COUNT(*) FROM overtime_correction_drafts WHERE token = :token'
);
$draftStatement->execute(array('token' => $token));
hrm_test_assert((int) $draftStatement->fetchColumn() === 1, 'S-2-4 unconfirmed draft remains ephemeral');

// 模擬離開：不呼叫 confirm 或 cancel，直接再次透過正式 API 讀取現值。
$current = hrm_http_json('GET', '/payrolls/correction/4');
hrm_record_contract(
    $evidence,
    'API-001-C3',
    'S-2-4',
    'GET',
    '/payrolls/{id}/correction',
    $current['status'],
    null,
    $current['json']
);

// 主斷言：未確認的預覽不得改變再次讀取的加班與計薪現值。
$currentIsOk = hrm_test_assert(
    $current['status'] === 200,
    'S-2-4 correction GET after leaving returns HTTP 200'
);
hrm_test_assert(
    $currentIsOk && $current['json'] === $before['json'],
    'S-2-4 correction GET remains at pre-preview values'
);

$afterRecord = $pdo->query(
    'SELECT started_at, ended_at, break_minutes, updated_at
     FROM overtime_records
     WHERE id = 4'
)->fetch();
hrm_test_assert($afterRecord === $beforeRecord, 'S-2-4 overtime record remains unchanged');
hrm_test_assert(
    (int) $pdo->query('SELECT COUNT(*) FROM employee_hourly_rate_versions')->fetchColumn()
        === $beforeRateVersions,
    'S-2-4 does not write employee hourly rate versions'
);
hrm_test_assert(
    (int) $pdo->query('SELECT COUNT(*) FROM company_payroll_rule_versions')->fetchColumn()
        === $beforeRuleVersions,
    'S-2-4 does not write company payroll rule versions'
);
hrm_test_assert(
    (int) $pdo->query('SELECT COUNT(*) FROM overtime_corrections')->fetchColumn()
        === $beforeCorrections,
    'S-2-4 does not write permanent correction audit'
);
