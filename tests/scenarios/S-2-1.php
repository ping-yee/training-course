<?php

// 001-overtime-correction / US-2 (預覽本筆差異後再正式確認變更)

$resetExit = 0;
passthru('php ' . escapeshellarg(dirname(__DIR__) . '/reset_and_seed.php'), $resetExit);
hrm_test_assert($resetExit === 0, 'S-2-1 fixture reset succeeds');

$previewRequest = array(
    'started_at' => '18:00',
    'ended_at' => '19:50',
    'break_minutes' => 0,
    'hourly_rate' => 260,
    'billing_unit_minutes' => 15,
    'remainder_policy' => 'floor',
    'effective_from' => '2026-08-01',
    'reason' => '只預覽目前這筆加班差異',
);
$preview = hrm_http_json('POST', '/payrolls/correction_preview/4', $previewRequest);
hrm_record_contract(
    $evidence,
    'API-002-C3',
    'S-2-1',
    'POST',
    '/payrolls/{id}/correction/preview',
    $preview['status'],
    $previewRequest,
    $preview['json']
);

$previewIsOk = hrm_test_assert($preview['status'] === 200, 'S-2-1 preview returns HTTP 200');
if ($previewIsOk) {
    $collectRecordIdsFromResponse = function ($value) use (&$collectRecordIdsFromResponse) {
        $ids = array();
        if (!is_array($value)) {
            return $ids;
        }
        foreach ($value as $key => $child) {
            if ($key === 'overtime_record_id') {
                $ids[] = (int) $child;
            }
            $ids = array_merge($ids, $collectRecordIdsFromResponse($child));
        }
        return $ids;
    };
    $responseRecordIds = $collectRecordIdsFromResponse($preview['json']);

    // 主斷言：同員工另有 seed id=2、6，回應仍只能識別目前預覽的 id=4。
    hrm_test_assert(
        $responseRecordIds === array(4),
        'S-2-1 preview contains only overtime record 4 and excludes records 2 and 6'
    );
    hrm_test_assert(
        isset($preview['json']['before'], $preview['json']['after'])
            && is_array($preview['json']['before'])
            && is_array($preview['json']['after'])
            && !isset($preview['json']['before'][0])
            && !isset($preview['json']['after'][0]),
        'S-2-1 preview returns one before snapshot and one after snapshot'
    );
}
