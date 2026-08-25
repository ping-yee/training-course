<?php

// 001-overtime-correction / US-2 (預覽本筆差異後再正式確認變更)

$resetExit = 0;
passthru('php ' . escapeshellarg(dirname(__DIR__) . '/reset_and_seed.php'), $resetExit);
hrm_test_assert($resetExit === 0, 'S-2-6 fixture reset succeeds');

$otherBefore = hrm_http_json('GET', '/payrolls/correction/6');
hrm_test_assert($otherBefore['status'] === 200, 'S-2-6 other correction GET before confirm returns HTTP 200');

$previewRequest = array(
    'started_at' => '18:10',
    'ended_at' => '20:00',
    'break_minutes' => 10,
    'hourly_rate' => 260,
    'billing_unit_minutes' => 20,
    'remainder_policy' => 'ceil',
    'effective_from' => '2026-08-01',
    'reason' => '八月起同範圍加班套用新規',
);
$preview = hrm_http_json('POST', '/payrolls/correction_preview/4', $previewRequest);
hrm_test_assert($preview['status'] === 200, 'S-2-6 preview returns HTTP 200');

$confirmRequest = array(
    'token' => isset($preview['json']['token']) ? $preview['json']['token'] : '',
);
$confirm = hrm_http_json('POST', '/payrolls/correction_confirm/4', $confirmRequest);
hrm_test_assert($confirm['status'] === 200, 'S-2-6 confirm returns HTTP 200');

$otherAfter = hrm_http_json('GET', '/payrolls/correction/6');
hrm_record_contract(
    $evidence,
    'API-001-C3',
    'S-2-6',
    'GET',
    '/payrolls/{id}/correction',
    $otherAfter['status'],
    null,
    $otherAfter['json']
);
$otherIsOk = hrm_test_assert(
    $otherAfter['status'] === 200,
    'S-2-6 other correction GET after confirm returns HTTP 200'
);

// 主斷言：同員工且工作日在生效日後的另一筆加班，查詢時必須套用新版本計薪。
hrm_test_assert(
    $otherIsOk
        && isset(
            $otherAfter['json']['overtime_record_id'],
            $otherAfter['json']['work_date'],
            $otherAfter['json']['hourly_rate'],
            $otherAfter['json']['billing_unit_minutes'],
            $otherAfter['json']['remainder_policy'],
            $otherAfter['json']['payable_minutes'],
            $otherAfter['json']['overtime_pay'],
            $otherAfter['json']['effective_from']
        )
        && (int) $otherAfter['json']['overtime_record_id'] === 6
        && $otherAfter['json']['work_date'] === '2026-08-15'
        && (int) $otherAfter['json']['hourly_rate'] === 260
        && (int) $otherAfter['json']['billing_unit_minutes'] === 20
        && $otherAfter['json']['remainder_policy'] === 'ceil'
        && (int) $otherAfter['json']['payable_minutes'] === 80
        && (int) $otherAfter['json']['overtime_pay'] === 462
        && $otherAfter['json']['effective_from'] === '2026-08-01'
        && (int) $otherAfter['json']['hourly_rate'] !== (int) $otherBefore['json']['hourly_rate']
        && (int) $otherAfter['json']['billing_unit_minutes']
            !== (int) $otherBefore['json']['billing_unit_minutes'],
    'S-2-6 other overtime query reflects effective-dated payroll versions'
);
