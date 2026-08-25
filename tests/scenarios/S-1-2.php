<?php

// 001-overtime-correction / US-1 (在現有後台更正加班資料與計薪方式)

$resetExit = 0;
passthru('php ' . escapeshellarg(dirname(__DIR__) . '/reset_and_seed.php'), $resetExit);
hrm_test_assert($resetExit === 0, 'S-1-2 fixture reset succeeds');

$baseRequest = array(
    'started_at' => '18:00',
    'ended_at' => '19:45',
    'break_minutes' => 0,
    'hourly_rate' => 260,
    'billing_unit_minutes' => 30,
    'effective_from' => '2026-08-01',
    'reason' => '驗證三種未滿單位處理選項皆可預覽',
);
$expectedPayableMinutes = array(
    'floor' => 90,
    'half_up' => 120,
    'ceil' => 120,
);

foreach ($expectedPayableMinutes as $policy => $payableMinutes) {
    $request = $baseRequest;
    $request['remainder_policy'] = $policy;
    $preview = hrm_http_json('POST', '/payrolls/correction_preview/4', $request);
    hrm_record_contract(
        $evidence,
        'API-002-C1',
        'S-1-2',
        'POST',
        '/payrolls/{id}/correction/preview',
        $preview['status'],
        $request,
        $preview['json']
    );

    $accepted = hrm_test_assert(
        $preview['status'] === 200,
        'S-1-2 preview accepts remainder policy ' . $policy . ' with HTTP 200'
    );
    if ($accepted) {
        hrm_test_assert(
            isset($preview['json']['after']['remainder_policy'])
                && $preview['json']['after']['remainder_policy'] === $policy,
            'S-1-2 preview returns after.remainder_policy ' . $policy
        );
        hrm_test_assert(
            (int) $preview['json']['after']['payable_minutes'] === $payableMinutes,
            'S-1-2 preview calculates payable minutes for ' . $policy
        );
    }
}
