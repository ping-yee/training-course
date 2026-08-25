<?php

// 001-overtime-correction / US-1 (在現有後台更正加班資料與計薪方式)

$resetExit = 0;
passthru('php ' . escapeshellarg(dirname(__DIR__) . '/reset_and_seed.php'), $resetExit);
hrm_test_assert($resetExit === 0, 'S-1-4 fixture reset succeeds');

$previewRequest = array(
    'started_at' => '18:00',
    'ended_at' => '19:25',
    'break_minutes' => 0,
    'hourly_rate' => 240,
    'billing_unit_minutes' => 15,
    'remainder_policy' => 'half_up',
    'effective_from' => '2026-08-01',
    'reason' => '只更正計薪方式',
);
$preview = hrm_http_json('POST', '/payrolls/correction_preview/4', $previewRequest);
hrm_record_contract(
    $evidence,
    'API-002-C1',
    'S-1-4',
    'POST',
    '/payrolls/{id}/correction/preview',
    $preview['status'],
    $previewRequest,
    $preview['json']
);

// 主斷言：加班時間維持原值、只變更計薪方式時，preview 仍須接受請求。
$accepted = hrm_test_assert(
    $preview['status'] === 200,
    'S-1-4 preview accepts payroll-rule-only change with HTTP 200'
);
if ($accepted) {
    hrm_test_assert(
        isset($preview['json']['after']['ended_at'])
            && $preview['json']['after']['ended_at'] === '2026-08-08 19:25:00',
        'S-1-4 preview preserves seeded overtime end'
    );
    hrm_test_assert(
        (int) $preview['json']['after']['billing_unit_minutes'] === 15
            && $preview['json']['after']['remainder_policy'] === 'half_up',
        'S-1-4 preview returns changed payroll rule'
    );
    hrm_test_assert(
        isset($preview['json']['after']['effective_from'])
            && $preview['json']['after']['effective_from'] === '2026-08-01',
        'S-1-4 preview returns changed effective date'
    );
}
