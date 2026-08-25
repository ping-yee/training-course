<?php

// 001-overtime-correction / US-2 (預覽本筆差異後再正式確認變更)

$resetExit = 0;
passthru('php ' . escapeshellarg(dirname(__DIR__) . '/reset_and_seed.php'), $resetExit);
hrm_test_assert($resetExit === 0, 'S-2-2 fixture reset succeeds');

$previewRequest = array(
    'started_at' => '18:10',
    'ended_at' => '20:00',
    'break_minutes' => 10,
    'hourly_rate' => 260,
    'billing_unit_minutes' => 20,
    'remainder_policy' => 'ceil',
    'effective_from' => '2026-08-01',
    'reason' => '確認後永久套用本筆加班與計薪設定',
);
$preview = hrm_http_json('POST', '/payrolls/correction_preview/4', $previewRequest);
hrm_test_assert($preview['status'] === 200, 'S-2-2 preview returns HTTP 200');
$token = isset($preview['json']['token']) ? $preview['json']['token'] : '';
$confirmRequest = array('token' => $token);
$confirm = hrm_http_json('POST', '/payrolls/correction_confirm/4', $confirmRequest);
hrm_record_contract(
    $evidence,
    'API-003-C1',
    'S-2-2',
    'POST',
    '/payrolls/{id}/correction/confirm',
    $confirm['status'],
    $confirmRequest,
    $confirm['json']
);

// 主斷言：正式確認必須成功，後續才檢查永久資料與一次性 token。
$confirmIsOk = hrm_test_assert($confirm['status'] === 200, 'S-2-2 confirm returns HTTP 200');
if ($confirmIsOk) {
    hrm_test_assert(
        isset(
            $confirm['json']['overtime_record_id'],
            $confirm['json']['correction_id'],
            $confirm['json']['confirmed_at']
        ) && (int) $confirm['json']['overtime_record_id'] === 4,
        'S-2-2 confirm response identifies the permanent correction'
    );

    $pdo = Database::connection();
    $recordStatement = $pdo->prepare(
        'SELECT employee_id, started_at, ended_at, break_minutes
         FROM overtime_records
         WHERE id = :id'
    );
    $recordStatement->execute(array('id' => 4));
    $storedRecord = $recordStatement->fetch();
    hrm_test_assert(
        $storedRecord
            && $storedRecord['started_at'] === '2026-08-08 18:10:00'
            && $storedRecord['ended_at'] === '2026-08-08 20:00:00'
            && (int) $storedRecord['break_minutes'] === 10,
        'S-2-2 overtime fields are permanently updated'
    );

    $rateStatement = $pdo->prepare(
        'SELECT hourly_rate
         FROM employee_hourly_rate_versions
         WHERE employee_id = :employee_id AND effective_from = :effective_from'
    );
    $rateStatement->execute(array('employee_id' => 102, 'effective_from' => '2026-08-01'));
    hrm_test_assert(
        (int) $rateStatement->fetchColumn() === 260,
        'S-2-2 employee hourly rate version is stored'
    );

    $ruleStatement = $pdo->prepare(
        'SELECT billing_unit_minutes, remainder_policy
         FROM company_payroll_rule_versions
         WHERE company_id = :company_id AND effective_from = :effective_from'
    );
    $ruleStatement->execute(array('company_id' => 23, 'effective_from' => '2026-08-01'));
    $storedRule = $ruleStatement->fetch();
    hrm_test_assert(
        $storedRule
            && (int) $storedRule['billing_unit_minutes'] === 20
            && $storedRule['remainder_policy'] === 'ceil',
        'S-2-2 company payroll rule version is stored'
    );

    $correctionStatement = $pdo->prepare(
        'SELECT reason, effective_from, before_snapshot, after_snapshot
         FROM overtime_corrections
         WHERE id = :id AND overtime_record_id = :overtime_record_id'
    );
    $correctionStatement->execute(array(
        'id' => (int) $confirm['json']['correction_id'],
        'overtime_record_id' => 4,
    ));
    $storedCorrection = $correctionStatement->fetch();
    hrm_test_assert(
        $storedCorrection
            && $storedCorrection['reason'] === $previewRequest['reason']
            && $storedCorrection['effective_from'] === $previewRequest['effective_from']
            && is_array(json_decode($storedCorrection['before_snapshot'], true))
            && is_array(json_decode($storedCorrection['after_snapshot'], true)),
        'S-2-2 permanent correction audit is stored'
    );

    $draftStatement = $pdo->prepare(
        'SELECT COUNT(*) FROM overtime_correction_drafts WHERE token = :token'
    );
    $draftStatement->execute(array('token' => $token));
    hrm_test_assert((int) $draftStatement->fetchColumn() === 0, 'S-2-2 confirmed draft is deleted');

    $current = hrm_http_json('GET', '/payrolls/correction/4');
    hrm_record_contract(
        $evidence,
        'API-001-C3',
        'S-2-2',
        'GET',
        '/payrolls/{id}/correction',
        $current['status'],
        null,
        $current['json']
    );
    hrm_test_assert($current['status'] === 200, 'S-2-2 correction GET returns HTTP 200');
    hrm_test_assert(
        isset($current['json']['started_at'])
            && $current['json']['started_at'] === '18:10'
            && $current['json']['ended_at'] === '20:00'
            && (int) $current['json']['break_minutes'] === 10
            && (int) $current['json']['hourly_rate'] === 260
            && (int) $current['json']['billing_unit_minutes'] === 20
            && $current['json']['remainder_policy'] === 'ceil'
            && $current['json']['effective_from'] === '2026-08-01'
            && $current['json']['reason'] === $previewRequest['reason'],
        'S-2-2 correction GET reflects confirmed values'
    );

    $reused = hrm_http_json('POST', '/payrolls/correction_confirm/4', $confirmRequest);
    hrm_record_contract(
        $evidence,
        'API-003-C3',
        'S-2-2',
        'POST',
        '/payrolls/{id}/correction/confirm',
        $reused['status'],
        $confirmRequest,
        $reused['json']
    );
    hrm_test_assert(
        $reused['status'] === 404
            && isset($reused['json']['error']['code'])
            && $reused['json']['error']['code'] === 'NOT_FOUND',
        'S-2-2 reused token returns HTTP 404 NOT_FOUND'
    );
}

$resetExit = 0;
passthru('php ' . escapeshellarg(dirname(__DIR__) . '/reset_and_seed.php'), $resetExit);
hrm_test_assert($resetExit === 0, 'S-2-2 conflict fixture reset succeeds');
$conflictPreview = hrm_http_json('POST', '/payrolls/correction_preview/4', $previewRequest);
hrm_test_assert($conflictPreview['status'] === 200, 'S-2-2 conflict preview returns HTTP 200');
$conflictToken = isset($conflictPreview['json']['token']) ? $conflictPreview['json']['token'] : '';
$conflictRequest = array('token' => $conflictToken);

$pdo = Database::connection();
$pdo->exec(
    "UPDATE overtime_records
     SET ended_at = '2026-08-08 19:40:00', updated_at = DATE_ADD(updated_at, INTERVAL 1 SECOND)
     WHERE id = 4"
);
$conflict = hrm_http_json('POST', '/payrolls/correction_confirm/4', $conflictRequest);
hrm_record_contract(
    $evidence,
    'API-003-C2',
    'S-2-2',
    'POST',
    '/payrolls/{id}/correction/confirm',
    $conflict['status'],
    $conflictRequest,
    $conflict['json']
);
hrm_test_assert(
    $conflict['status'] === 409
        && isset($conflict['json']['error']['code'])
        && $conflict['json']['error']['code'] === 'CONFLICT',
    'S-2-2 changed source returns HTTP 409 CONFLICT'
);
