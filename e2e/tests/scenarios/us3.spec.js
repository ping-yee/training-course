const { test, expect } = require('@playwright/test');
const {
  installApiMocks,
  recordFrontend,
  MONTHLY_AUG,
  MONTHLY_EMPTY,
} = require('../../helpers/mock');

test.describe('US-3 frontend scenarios', () => {
  test('S-3-1 月結查詢反映已生效更正 @US-3 @S-3-1', async ({ page }) => {
    await installApiMocks(page, { monthly: MONTHLY_AUG });
    await page.goto('/reports/monthly?month=2026-08');
    await expect(page.getByText('選擇月份後查詢即可看到已生效的更正結果，無需另外重新產生。')).toBeVisible();
    await expect(page.getByRole('button', { name: '重新產生' })).toHaveCount(0);
    await expect(page.locator('tr[data-record-id="4"] [data-field="payable-minutes"]')).toHaveText('105');
    await expect(page.locator('tr[data-record-id="4"] [data-field="overtime-pay"]')).toHaveText('607');
    recordFrontend(
      'API-005-C1',
      'S-3-1',
      'GET',
      '/reports/monthly',
      200,
      null,
      MONTHLY_AUG
    );
  });

  test('S-3-2 無加班月份回傳可理解空結果 @US-3 @S-3-2', async ({ page }) => {
    await installApiMocks(page, { emptyMonth: '2025-01' });
    await page.goto('/reports/monthly?month=2025-01');
    await expect(page.locator('#monthly-empty')).toHaveText('此月份沒有加班資料。');
    recordFrontend(
      'API-005-C1',
      'S-3-2',
      'GET',
      '/reports/monthly',
      200,
      null,
      { ...MONTHLY_EMPTY, month: '2025-01' }
    );
  });
});
