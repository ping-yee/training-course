<?php

// 001-overtime-correction / US-3 (以既有月結報表核對更正後結果)

$resetExit = 0;
passthru('php ' . escapeshellarg(dirname(__DIR__) . '/reset_and_seed.php'), $resetExit);
hrm_test_assert($resetExit === 0, 'S-3-1 fixture reset succeeds');

$correctionRequest = array(
    'started_at' => '18:10',
    'ended_at' => '20:00',
    'break_minutes' => 10,
    'hourly_rate' => 260,
    'billing_unit_minutes' => 20,
    'remainder_policy' => 'ceil',
    'effective_from' => '2026-08-01',
    'reason' => '月結查詢驗證已生效更正',
);
$preview = hrm_http_json('POST', '/payrolls/correction_preview/4', $correctionRequest);
hrm_test_assert($preview['status'] === 200, 'S-3-1 correction preview returns HTTP 200');
$token = isset($preview['json']['token']) ? $preview['json']['token'] : '';
$confirm = hrm_http_json('POST', '/payrolls/correction_confirm/4', array('token' => $token));
hrm_test_assert($confirm['status'] === 200, 'S-3-1 correction confirm returns HTTP 200');

$monthly = hrm_http_json('GET', '/reports/monthly?month=2026-08');
hrm_record_contract(
    $evidence,
    'API-005-C1',
    'S-3-1',
    'GET',
    '/reports/monthly',
    $monthly['status'],
    null,
    $monthly['json']
);
$monthlyIsOk = hrm_test_assert($monthly['status'] === 200, 'S-3-1 monthly report returns HTTP 200');
if ($monthlyIsOk) {
    $correctedRow = null;
    if (isset($monthly['json']['rows']) && is_array($monthly['json']['rows'])) {
        foreach ($monthly['json']['rows'] as $row) {
            if (isset($row['overtime_record_id']) && (int) $row['overtime_record_id'] === 4) {
                $correctedRow = $row;
                break;
            }
        }
    }

    // 主斷言：月結即時套用 2026-08-01 起生效的時薪與計薪規則。
    hrm_test_assert(
        $correctedRow
            && (int) $correctedRow['raw_minutes'] === 100
            && (int) $correctedRow['payable_minutes'] === 100
            && (int) $correctedRow['overtime_pay'] === 578,
        'S-3-1 monthly row reflects the effective correction without regeneration'
    );
}

$invalidMonthly = hrm_http_json('GET', '/reports/monthly?month=2026-8');
hrm_record_contract(
    $evidence,
    'API-005-C2',
    'S-3-1',
    'GET',
    '/reports/monthly',
    $invalidMonthly['status'],
    null,
    $invalidMonthly['json']
);
hrm_test_assert(
    $invalidMonthly['status'] === 400
        && isset($invalidMonthly['json']['error']['code'])
        && $invalidMonthly['json']['error']['code'] === 'VALIDATION_ERROR',
    'S-3-1 invalid month returns HTTP 400 VALIDATION_ERROR'
);
