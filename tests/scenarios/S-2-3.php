<?php

// 001-overtime-correction / US-2 (預覽本筆差異後再正式確認變更)

$resetExit = 0;
passthru('php ' . escapeshellarg(dirname(__DIR__) . '/reset_and_seed.php'), $resetExit);
hrm_test_assert($resetExit === 0, 'S-2-3 fixture reset succeeds');

$before = hrm_http_json('GET', '/payrolls/correction/4');
hrm_test_assert($before['status'] === 200, 'S-2-3 correction GET before preview returns HTTP 200');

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
    'reason' => '本次預覽將中止且不得永久保存',
);
$preview = hrm_http_json('POST', '/payrolls/correction_preview/4', $previewRequest);
hrm_test_assert($preview['status'] === 200, 'S-2-3 preview returns HTTP 200');
$token = isset($preview['json']['token']) ? $preview['json']['token'] : '';

$cancelRequest = array('token' => $token);
$cancel = hrm_http_json('POST', '/payrolls/correction_cancel/4', $cancelRequest);
hrm_record_contract(
    $evidence,
    'API-004-C1',
    'S-2-3',
    'POST',
    '/payrolls/{id}/correction/cancel',
    $cancel['status'],
    $cancelRequest,
    $cancel['json']
);

// 主斷言：有效預覽憑證必須可中止，才可證明本次變更未永久保存。
$cancelIsOk = hrm_test_assert($cancel['status'] === 200, 'S-2-3 cancel returns HTTP 200');
hrm_test_assert(
    $cancelIsOk
        && isset($cancel['json']['cancelled'], $cancel['json']['overtime_record_id'])
        && $cancel['json']['cancelled'] === true
        && (int) $cancel['json']['overtime_record_id'] === 4,
    'S-2-3 cancel response identifies deleted draft'
);

$draftStatement = $pdo->prepare(
    'SELECT COUNT(*) FROM overtime_correction_drafts WHERE token = :token'
);
$draftStatement->execute(array('token' => $token));
hrm_test_assert((int) $draftStatement->fetchColumn() === 0, 'S-2-3 cancelled draft is physically deleted');

$afterRecord = $pdo->query(
    'SELECT started_at, ended_at, break_minutes, updated_at
     FROM overtime_records
     WHERE id = 4'
)->fetch();
hrm_test_assert($afterRecord === $beforeRecord, 'S-2-3 overtime record remains unchanged');
hrm_test_assert(
    (int) $pdo->query('SELECT COUNT(*) FROM employee_hourly_rate_versions')->fetchColumn()
        === $beforeRateVersions,
    'S-2-3 does not write employee hourly rate versions'
);
hrm_test_assert(
    (int) $pdo->query('SELECT COUNT(*) FROM company_payroll_rule_versions')->fetchColumn()
        === $beforeRuleVersions,
    'S-2-3 does not write company payroll rule versions'
);
hrm_test_assert(
    (int) $pdo->query('SELECT COUNT(*) FROM overtime_corrections')->fetchColumn()
        === $beforeCorrections,
    'S-2-3 does not write permanent correction audit'
);

$current = hrm_http_json('GET', '/payrolls/correction/4');
hrm_record_contract(
    $evidence,
    'API-001-C3',
    'S-2-3',
    'GET',
    '/payrolls/{id}/correction',
    $current['status'],
    null,
    $current['json']
);
hrm_test_assert($current['status'] === 200, 'S-2-3 correction GET after cancel returns HTTP 200');
hrm_test_assert($current['json'] === $before['json'], 'S-2-3 correction GET remains at pre-preview values');

$invalidRequest = array('token' => 'drf_missing_token');
$invalid = hrm_http_json('POST', '/payrolls/correction_cancel/4', $invalidRequest);
hrm_record_contract(
    $evidence,
    'API-004-C2',
    'S-2-3',
    'POST',
    '/payrolls/{id}/correction/cancel',
    $invalid['status'],
    $invalidRequest,
    $invalid['json']
);
hrm_test_assert(
    $invalid['status'] === 404
        && isset($invalid['json']['error']['code'])
        && $invalid['json']['error']['code'] === 'NOT_FOUND',
    'S-2-3 invalid token returns HTTP 404 NOT_FOUND'
);
