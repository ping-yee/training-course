const { test, expect } = require('@playwright/test');
const {
  installApiMocks,
  recordFrontend,
  fillExampleCorrection,
  EXAMPLE_FORM,
  EXAMPLE_PREVIEW,
  JULY_FORM,
  OTHER_AUG_FORM,
} = require('../../helpers/mock');

test.describe('US-2 frontend scenarios', () => {
  test('S-2-1 預覽只含目前這筆加班差異 @US-2 @S-2-1', async ({ page }) => {
    const state = await installApiMocks(page);
    await page.goto('/payrolls/edit/4');
    await fillExampleCorrection(page);
    await page.getByRole('button', { name: '預覽差異' }).click();
    await expect(page.locator('#banner')).toHaveText('以下差異尚未永久生效，請確認後再送出。');
    await expect(page.locator('#preview-meta')).toContainText('僅本筆');
    await expect(page.locator('#diff-body tr')).toHaveCount(8);
    await expect(page.locator('body')).not.toContainText('2026-08-15');
    recordFrontend(
      'API-002-C3',
      'S-2-1',
      'POST',
      '/payrolls/{id}/correction/preview',
      200,
      state.lastPreviewRequest,
      state.lastPreviewResponse || EXAMPLE_PREVIEW
    );
  });

  test('S-2-2 確認後永久生效 @US-2 @S-2-2', async ({ page }) => {
    await installApiMocks(page);
    await page.goto('/payrolls/edit/4');
    await fillExampleCorrection(page);
    await page.getByRole('button', { name: '預覽差異' }).click();
    await page.getByRole('button', { name: '確認變更' }).click();
    await expect(page).toHaveURL(/toast=confirmed/);
    await expect(page.locator('#toast')).toHaveText('更正已生效');
    recordFrontend(
      'API-003-C1',
      'S-2-2',
      'POST',
      '/payrolls/{id}/correction/confirm',
      200,
      { token: 'drf_mock_frontend_example_token' },
      {
        overtime_record_id: 4,
        correction_id: 9001,
        confirmed_at: '2026-08-25 12:00:00',
      }
    );
  });

  test('S-2-3 中止後不永久保存 @US-2 @S-2-3', async ({ page }) => {
    await installApiMocks(page);
    await page.goto('/payrolls/edit/4');
    await fillExampleCorrection(page);
    await page.getByRole('button', { name: '預覽差異' }).click();
    await page.getByRole('button', { name: '中止更正' }).click();
    await expect(page).toHaveURL(/toast=cancelled/);
    await expect(page.locator('#toast')).toHaveText('已取消本次更正，資料未變更');
    await expect(page.locator('[data-field="payable-minutes"]')).toContainText('60');
    recordFrontend(
      'API-004-C1',
      'S-2-3',
      'POST',
      '/payrolls/{id}/correction/cancel',
      200,
      { token: 'drf_mock_frontend_example_token' },
      { cancelled: true, overtime_record_id: 4 }
    );
  });

  test('S-2-4 未確認離開後資料未生效 @US-2 @S-2-4', async ({ page }) => {
    await installApiMocks(page);
    await page.goto('/payrolls/edit/4');
    await fillExampleCorrection(page);
    await page.getByRole('button', { name: '預覽差異' }).click();
    await page.goto('/payrolls/view/4');
    await expect(page.locator('#toast')).toHaveCount(0);
    await expect(page.locator('[data-field="payable-minutes"]')).toContainText('60');
    await expect(page.locator('[data-field="ended-at"]')).toContainText('19:25');
    recordFrontend(
      'API-001-C3',
      'S-2-4',
      'GET',
      '/payrolls/{id}/correction',
      200,
      null,
      EXAMPLE_FORM
    );
  });

  test('S-2-5 生效日前的加班結果維持不變 @US-2 @S-2-5', async ({ page }) => {
    await installApiMocks(page);
    await page.goto('/payrolls/view/2');
    await expect(page.locator('[data-field="work-date"]')).toHaveText('2026-07-20');
    await expect(page.locator('[data-field="payable-minutes"]')).toContainText('60');
    await expect(page.locator('[data-field="overtime-pay"]')).toContainText('320');
    recordFrontend(
      'API-001-C3',
      'S-2-5',
      'GET',
      '/payrolls/{id}/correction',
      200,
      null,
      JULY_FORM
    );
  });

  test('S-2-6 確認後同範圍其他加班於查詢可見新規 @US-2 @S-2-6', async ({ page }) => {
    await installApiMocks(page);
    await page.goto('/payrolls/view/6');
    await expect(page.locator('[data-field="work-date"]')).toHaveText('2026-08-15');
    await expect(page.locator('[data-field="payable-minutes"]')).toContainText('60');
    await expect(page.locator('[data-field="hourly-rate"]')).toContainText('260');
    recordFrontend(
      'API-001-C3',
      'S-2-6',
      'GET',
      '/payrolls/{id}/correction',
      200,
      null,
      OTHER_AUG_FORM
    );
  });
});
