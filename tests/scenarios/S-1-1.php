<?php

// 001-overtime-correction / US-1 (在現有後台更正加班資料與計薪方式)

$resetExit = 0;
passthru('php ' . escapeshellarg(dirname(__DIR__) . '/reset_and_seed.php'), $resetExit);
hrm_test_assert($resetExit === 0, 'S-1-1 fixture reset succeeds');

$previewRequest = array(
    'started_at' => '18:00',
    'ended_at' => '19:50',
    'break_minutes' => 0,
    'hourly_rate' => 260,
    'billing_unit_minutes' => 15,
    'remainder_policy' => 'floor',
    'effective_from' => '2026-08-01',
    'reason' => '客戶補登正確下班時間並調整 8 月計薪資料',
);
$preview = hrm_http_json('POST', '/payrolls/correction_preview/4', $previewRequest);
hrm_record_contract(
    $evidence,
    'API-002-C1',
    'S-1-1',
    'POST',
    '/payrolls/{id}/correction/preview',
    $preview['status'],
    $previewRequest,
    $preview['json']
);

// 主斷言：未實作時 preview action 由正式 Dispatcher 回 404。
$previewIsOk = hrm_test_assert($preview['status'] === 200, 'S-1-1 preview returns HTTP 200');
if ($previewIsOk) {
    hrm_test_assert(is_array($preview['json']), 'S-1-1 preview returns JSON');
    hrm_test_assert(!empty($preview['json']['token']), 'S-1-1 preview returns a draft token');
    hrm_test_assert((int) $preview['json']['overtime_record_id'] === 4, 'S-1-1 preview identifies overtime record 4');
    hrm_test_assert((int) $preview['json']['before']['payable_minutes'] === 60, 'S-1-1 before uses seeded 30-minute floor rule');
    hrm_test_assert((int) $preview['json']['before']['overtime_pay'] === 320, 'S-1-1 before pay uses seeded rate');
    hrm_test_assert((int) $preview['json']['after']['payable_minutes'] === 105, 'S-1-1 after uses requested 15-minute floor rule');
    hrm_test_assert((int) $preview['json']['after']['overtime_pay'] === 607, 'S-1-1 after pay is recalculated');
}

$correction = hrm_http_json('GET', '/payrolls/correction/4');
hrm_record_contract(
    $evidence,
    'API-001-C1',
    'S-1-1',
    'GET',
    '/payrolls/{id}/correction',
    $correction['status'],
    null,
    $correction['json']
);
hrm_test_assert($correction['status'] === 200, 'S-1-1 correction form returns HTTP 200 after preview');
if ($correction['status'] === 200) {
    hrm_test_assert($correction['json']['employee_no'] === 'A02301', 'S-1-1 correction form returns seeded employee');
    hrm_test_assert($correction['json']['ended_at'] === '19:25', 'S-1-1 preview does not permanently change ended_at');
    hrm_test_assert((int) $correction['json']['hourly_rate'] === 240, 'S-1-1 preview does not permanently change hourly rate');
    hrm_test_assert((int) $correction['json']['billing_unit_minutes'] === 30, 'S-1-1 preview does not permanently change billing unit');
    hrm_test_assert($correction['json']['remainder_policy'] === 'floor', 'S-1-1 preview does not permanently change remainder policy');
}

$missing = hrm_http_json('GET', '/payrolls/correction/999999');
hrm_record_contract(
    $evidence,
    'API-001-C2',
    'S-1-1',
    'GET',
    '/payrolls/{id}/correction',
    $missing['status'],
    null,
    $missing['json']
);
hrm_test_assert($missing['status'] === 404, 'S-1-1 missing correction returns HTTP 404');
hrm_test_assert(
    isset($missing['json']['error']['code']) && $missing['json']['error']['code'] === 'NOT_FOUND',
    'S-1-1 missing correction returns NOT_FOUND JSON'
);

$invalidRequest = $previewRequest;
$invalidRequest['ended_at'] = '17:59';
$invalid = hrm_http_json('POST', '/payrolls/correction_preview/4', $invalidRequest);
hrm_record_contract(
    $evidence,
    'API-002-C2',
    'S-1-1',
    'POST',
    '/payrolls/{id}/correction/preview',
    $invalid['status'],
    $invalidRequest,
    $invalid['json']
);
hrm_test_assert($invalid['status'] === 400, 'S-1-1 invalid time returns HTTP 400');
hrm_test_assert(
    isset($invalid['json']['error']['code']) && $invalid['json']['error']['code'] === 'VALIDATION_ERROR',
    'S-1-1 invalid time returns VALIDATION_ERROR JSON'
);
