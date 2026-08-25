const { execSync } = require('child_process');
const { test, expect } = require('@playwright/test');
const { recordContract } = require('../../helpers/evidence');

const INTEGRATION_COMMAND = 'npx playwright test e2e/tests/system';

function resetSeed() {
  execSync('docker compose exec -T legacy-web php tests/reset_and_seed.php', {
    stdio: 'inherit',
  });
}

async function fillExample(page, overrides = {}) {
  const values = {
    started_at: '18:00',
    ended_at: '19:50',
    break_minutes: '0',
    hourly_rate: '260',
    billing_unit_minutes: '15',
    remainder_policy: 'floor',
    effective_from: '2026-08-01',
    reason: '客戶補登正確下班時間並調整 8 月計薪資料',
    ...overrides,
  };
  await page.waitForSelector('#ended_at');
  await page.fill('#started_at', values.started_at);
  await page.fill('#ended_at', values.ended_at);
  await page.fill('#break_minutes', values.break_minutes);
  await page.fill('#hourly_rate', values.hourly_rate);
  await page.fill('#billing_unit_minutes', values.billing_unit_minutes);
  await page.selectOption('#remainder_policy', values.remainder_policy);
  await page.fill('#effective_from', values.effective_from);
  await page.fill('#reason', values.reason);
}

async function captureViaProxy(page, urlIncludes) {
  const box = { value: null };
  await page.route(`**${urlIncludes}**`, async (route) => {
    const response = await route.fetch();
    const text = await response.text();
    let json = null;
    try {
      json = JSON.parse(text);
    } catch (error) {
      json = null;
    }
    box.value = {
      status: response.status(),
      request: route.request().postData()
        ? JSON.parse(route.request().postData())
        : null,
      response: json,
    };
    await route.fulfill({
      status: response.status(),
      headers: response.headers(),
      body: text,
    });
  });
  return box;
}

test.describe('integration system', () => {
  test('US-1 由明細進入更正並完成範例預覽輸入 @US-1', async ({ page, request }) => {
    resetSeed();
    const formBefore = await request.get('/payrolls/correction/4', {
      headers: { Accept: 'application/json' },
    });
    const formJson = await formBefore.json();
    recordContract('integration', INTEGRATION_COMMAND, {
      contract_id: 'API-001-C1',
      scenario_id: 'US-1',
      method: 'GET',
      path: '/payrolls/{id}/correction',
      status: formBefore.status(),
      request: null,
      response: formJson,
    });

    const previewBox = await captureViaProxy(page, '/payrolls/correction_preview/');
    await page.goto('/payrolls/view/4');
    await page.getByRole('link', { name: '更正加班／計薪' }).click();
    await fillExample(page);
    await page.getByRole('button', { name: '預覽差異' }).click();
    await expect(page).toHaveURL(/\/payrolls\/preview\/4/);
    expect(previewBox.value).toBeTruthy();
    recordContract('integration', INTEGRATION_COMMAND, {
      contract_id: 'API-002-C1',
      scenario_id: 'US-1',
      method: 'POST',
      path: '/payrolls/{id}/correction/preview',
      status: previewBox.value.status,
      request: previewBox.value.request,
      response: previewBox.value.response,
    });

    await expect(page.locator('#banner')).toHaveText('以下差異尚未永久生效，請確認後再送出。');
    await expect(page.locator('#diff-body')).toContainText('19:50');
    await expect(page.locator('#diff-body')).toContainText('105');

    const stillOriginal = await request.get('/payrolls/correction/4', {
      headers: { Accept: 'application/json' },
    });
    const stillJson = await stillOriginal.json();
    expect(stillJson.ended_at).toBe('19:25');
    expect(stillJson.hourly_rate).toBe(240);
  });

  test('US-2 預覽後確認生效且中止路徑不保存 @US-2', async ({ page, request }) => {
    resetSeed();
    const previewBox = await captureViaProxy(page, '/payrolls/correction_preview/');
    const confirmBox = await captureViaProxy(page, '/payrolls/correction_confirm/');
    await page.goto('/payrolls/edit/4');
    await fillExample(page);
    await page.getByRole('button', { name: '預覽差異' }).click();
    await expect(page).toHaveURL(/\/payrolls\/preview\/4/);
    expect(previewBox.value).toBeTruthy();
    recordContract('integration', INTEGRATION_COMMAND, {
      contract_id: 'API-002-C3',
      scenario_id: 'US-2',
      method: 'POST',
      path: '/payrolls/{id}/correction/preview',
      status: previewBox.value.status,
      request: previewBox.value.request,
      response: previewBox.value.response,
    });

    await page.getByRole('button', { name: '確認變更' }).click();
    await expect(page.locator('#toast')).toHaveText('更正已生效');
    expect(confirmBox.value).toBeTruthy();
    recordContract('integration', INTEGRATION_COMMAND, {
      contract_id: 'API-003-C1',
      scenario_id: 'US-2',
      method: 'POST',
      path: '/payrolls/{id}/correction/confirm',
      status: confirmBox.value.status,
      request: confirmBox.value.request,
      response: confirmBox.value.response,
    });
    await expect(page.locator('[data-field="payable-minutes"]')).toContainText('105');

    resetSeed();
    const cancelBox = await captureViaProxy(page, '/payrolls/correction_cancel/');
    await page.goto('/payrolls/edit/4');
    await fillExample(page);
    await page.getByRole('button', { name: '預覽差異' }).click();
    await expect(page).toHaveURL(/\/payrolls\/preview\/4/);
    await page.getByRole('button', { name: '中止更正' }).click();
    await expect(page.locator('#toast')).toHaveText('已取消本次更正，資料未變更');
    expect(cancelBox.value).toBeTruthy();
    recordContract('integration', INTEGRATION_COMMAND, {
      contract_id: 'API-004-C1',
      scenario_id: 'US-2',
      method: 'POST',
      path: '/payrolls/{id}/correction/cancel',
      status: cancelBox.value.status,
      request: cancelBox.value.request,
      response: cancelBox.value.response,
    });

    const current = await request.get('/payrolls/correction/4', {
      headers: { Accept: 'application/json' },
    });
    const currentJson = await current.json();
    expect(currentJson.ended_at).toBe('19:25');
    expect(currentJson.hourly_rate).toBe(240);
  });

  test('US-3 月結查詢反映已生效更正 @US-3', async ({ page, request }) => {
    resetSeed();
    await page.goto('/payrolls/edit/4');
    await fillExample(page, {
      started_at: '18:10',
      ended_at: '20:00',
      break_minutes: '10',
      hourly_rate: '260',
      billing_unit_minutes: '20',
      remainder_policy: 'ceil',
      effective_from: '2026-08-01',
      reason: '月結查詢驗證已生效更正',
    });
    await page.getByRole('button', { name: '預覽差異' }).click();
    await expect(page).toHaveURL(/\/payrolls\/preview\/4/);
    await page.getByRole('button', { name: '確認變更' }).click();
    await expect(page.locator('#toast')).toHaveText('更正已生效');

    await page.goto('/reports/monthly?month=2026-08');
    await expect(page.getByText('選擇月份後查詢即可看到已生效的更正結果，無需另外重新產生。')).toBeVisible();
    await expect(page.getByRole('button', { name: '重新產生' })).toHaveCount(0);
    await expect(page.locator('tr[data-record-id="4"] [data-field="payable-minutes"]')).toHaveText('100');
    await expect(page.locator('tr[data-record-id="4"] [data-field="overtime-pay"]')).toHaveText('578');

    const monthly = await request.get('/reports/monthly?month=2026-08', {
      headers: { Accept: 'application/json' },
    });
    const monthlyJson = await monthly.json();
    recordContract('integration', INTEGRATION_COMMAND, {
      contract_id: 'API-005-C1',
      scenario_id: 'US-3',
      method: 'GET',
      path: '/reports/monthly',
      status: monthly.status(),
      request: null,
      response: monthlyJson,
    });
  });
});
