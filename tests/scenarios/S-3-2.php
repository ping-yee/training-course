<?php

// 001-overtime-correction / US-3 (以既有月結報表核對更正後結果)

$resetExit = 0;
passthru('php ' . escapeshellarg(dirname(__DIR__) . '/reset_and_seed.php'), $resetExit);
hrm_test_assert($resetExit === 0, 'S-3-2 fixture reset succeeds');

$monthly = hrm_http_json('GET', '/reports/monthly?month=2025-01');
hrm_record_contract(
    $evidence,
    'API-005-C1',
    'S-3-2',
    'GET',
    '/reports/monthly',
    $monthly['status'],
    null,
    $monthly['json']
);

$monthlyIsOk = hrm_test_assert(
    $monthly['status'] === 200,
    'S-3-2 empty month returns HTTP 200'
);
if ($monthlyIsOk) {
    // 主斷言：查無加班資料時仍回傳可理解的空 rows，而非錯誤。
    hrm_test_assert(
        isset($monthly['json']['rows'])
            && is_array($monthly['json']['rows'])
            && count($monthly['json']['rows']) === 0,
        'S-3-2 empty month returns empty rows'
    );
}
