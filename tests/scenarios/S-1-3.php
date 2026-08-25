<?php

// 001-overtime-correction / US-1 (在現有後台更正加班資料與計薪方式)

$resetExit = 0;
passthru('php ' . escapeshellarg(dirname(__DIR__) . '/reset_and_seed.php'), $resetExit);
hrm_test_assert($resetExit === 0, 'S-1-3 fixture reset succeeds');

$previewRequest = array(
    'started_at' => '18:00',
    'ended_at' => '19:50',
    'break_minutes' => 0,
    'hourly_rate' => 240,
    'billing_unit_minutes' => 30,
    'remainder_policy' => 'floor',
    'effective_from' => '2000-01-01',
    'reason' => '只更正加班結束時間',
);
$preview = hrm_http_json('POST', '/payrolls/correction_preview/4', $previewRequest);
hrm_record_contract(
    $evidence,
    'API-002-C1',
    'S-1-3',
    'POST',
    '/payrolls/{id}/correction/preview',
    $preview['status'],
    $previewRequest,
    $preview['json']
);

// 主斷言：只送出變更的加班結束時間時，preview 仍須接受請求。
$accepted = hrm_test_assert(
    $preview['status'] === 200,
    'S-1-3 preview accepts ended_at-only change with HTTP 200'
);
if ($accepted) {
    hrm_test_assert(
        isset($preview['json']['after']['ended_at'])
            && $preview['json']['after']['ended_at'] === '2026-08-08 19:50:00',
        'S-1-3 preview returns changed ended_at'
    );
    hrm_test_assert(
        (int) $preview['json']['after']['hourly_rate'] === 240,
        'S-1-3 preview preserves seeded hourly rate'
    );
    hrm_test_assert(
        (int) $preview['json']['after']['billing_unit_minutes'] === 30
            && $preview['json']['after']['remainder_policy'] === 'floor',
        'S-1-3 preview preserves seeded payroll rule'
    );
}
