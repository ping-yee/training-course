<?php

// 001-overtime-correction / US-2 (預覽本筆差異後再正式確認變更)

$resetExit = 0;
passthru('php ' . escapeshellarg(dirname(__DIR__) . '/reset_and_seed.php'), $resetExit);
hrm_test_assert($resetExit === 0, 'S-2-5 fixture reset succeeds');

$julyBefore = hrm_http_json('GET', '/payrolls/correction/2');
hrm_test_assert($julyBefore['status'] === 200, 'S-2-5 July correction GET before confirm returns HTTP 200');

$previewRequest = array(
    'started_at' => '18:10',
    'ended_at' => '20:00',
    'break_minutes' => 10,
    'hourly_rate' => 260,
    'billing_unit_minutes' => 20,
    'remainder_policy' => 'ceil',
    'effective_from' => '2026-08-01',
    'reason' => '八月起套用新時薪與計薪方式',
);
$preview = hrm_http_json('POST', '/payrolls/correction_preview/4', $previewRequest);
hrm_test_assert($preview['status'] === 200, 'S-2-5 August preview returns HTTP 200');

$confirmRequest = array(
    'token' => isset($preview['json']['token']) ? $preview['json']['token'] : '',
);
$confirm = hrm_http_json('POST', '/payrolls/correction_confirm/4', $confirmRequest);
hrm_record_contract(
    $evidence,
    'API-003-C1',
    'S-2-5',
    'POST',
    '/payrolls/{id}/correction/confirm',
    $confirm['status'],
    $confirmRequest,
    $confirm['json']
);
hrm_test_assert($confirm['status'] === 200, 'S-2-5 August confirm returns HTTP 200');

$julyAfter = hrm_http_json('GET', '/payrolls/correction/2');
hrm_record_contract(
    $evidence,
    'API-001-C3',
    'S-2-5',
    'GET',
    '/payrolls/{id}/correction',
    $julyAfter['status'],
    null,
    $julyAfter['json']
);
$julyIsOk = hrm_test_assert(
    $julyAfter['status'] === 200,
    'S-2-5 July correction GET after confirm returns HTTP 200'
);

// 主斷言：8 月新版本不得回溯改變 7 月筆的計薪結果。
hrm_test_assert(
    $julyIsOk
        && isset(
            $julyAfter['json']['hourly_rate'],
            $julyAfter['json']['billing_unit_minutes'],
            $julyAfter['json']['remainder_policy'],
            $julyAfter['json']['payable_minutes'],
            $julyAfter['json']['overtime_pay']
        )
        && (int) $julyAfter['json']['hourly_rate'] === 240
        && (int) $julyAfter['json']['billing_unit_minutes'] === 30
        && $julyAfter['json']['remainder_policy'] === 'floor'
        && (int) $julyAfter['json']['payable_minutes'] === 60
        && (int) $julyAfter['json']['overtime_pay'] === 320
        && (int) $julyAfter['json']['hourly_rate'] === (int) $julyBefore['json']['hourly_rate']
        && (int) $julyAfter['json']['billing_unit_minutes']
            === (int) $julyBefore['json']['billing_unit_minutes']
        && $julyAfter['json']['remainder_policy'] === $julyBefore['json']['remainder_policy'],
    'S-2-5 July payroll result remains on baseline versions'
);
