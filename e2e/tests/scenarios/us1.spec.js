const { test, expect } = require('@playwright/test');
const {
  installApiMocks,
  recordFrontend,
  fillExampleCorrection,
  EXAMPLE_FORM,
  EXAMPLE_PREVIEW,
} = require('../../helpers/mock');

test.describe('US-1 frontend scenarios', () => {
  test('S-1-1 送出遠峰零售範例更正並取得預覽 @US-1 @S-1-1', async ({ page }) => {
    const state = await installApiMocks(page);
    await page.goto('/payrolls/view/4');
    await page.getByRole('link', { name: '更正加班／計薪' }).click();
    await expect(page).toHaveURL(/\/payrolls\/edit\/4/);
    await fillExampleCorrection(page);
    await page.getByRole('button', { name: '預覽差異' }).click();
    await expect(page).toHaveURL(/\/payrolls\/preview\/4/);
    await expect(page.locator('#banner')).toHaveText('以下差異尚未永久生效，請確認後再送出。');
    await expect(page.locator('#diff-body')).toContainText('19:25');
    await expect(page.locator('#diff-body')).toContainText('19:50');
    await expect(page.locator('#diff-body')).toContainText('105');
    await expect(page.locator('#diff-body')).toContainText('607');

    recordFrontend(
      'API-001-C1',
      'S-1-1',
      'GET',
      '/payrolls/{id}/correction',
      200,
      null,
      EXAMPLE_FORM
    );
    recordFrontend(
      'API-002-C1',
      'S-1-1',
      'POST',
      '/payrolls/{id}/correction/preview',
      200,
      state.lastPreviewRequest,
      state.lastPreviewResponse || EXAMPLE_PREVIEW
    );
  });

  test('S-1-2 接受三種未滿單位處理選項 @US-1 @S-1-2', async ({ page }) => {
    const state = await installApiMocks(page);
    for (const policy of ['floor', 'half_up', 'ceil']) {
      await page.goto('/payrolls/edit/4');
      await fillExampleCorrection(page, { remainder_policy: policy });
      await page.getByRole('button', { name: '預覽差異' }).click();
      await expect(page).toHaveURL(/\/payrolls\/preview\/4/);
      const label =
        policy === 'floor' ? '向下捨去' : policy === 'half_up' ? '四捨五入' : '直接進位';
      await expect(page.locator('#diff-body .after').nth(3)).toHaveText(label);
      await page.getByRole('link', { name: '返回修改' }).click();
    }
    recordFrontend(
      'API-002-C1',
      'S-1-2',
      'POST',
      '/payrolls/{id}/correction/preview',
      200,
      state.lastPreviewRequest,
      state.lastPreviewResponse || EXAMPLE_PREVIEW
    );
  });

  test('S-1-3 只改加班時間仍可預覽 @US-1 @S-1-3', async ({ page }) => {
    const state = await installApiMocks(page);
    await page.goto('/payrolls/edit/4');
    await page.waitForSelector('#ended_at');
    await page.fill('#ended_at', '19:50');
    await page.fill('#reason', '只改加班結束時間');
    await page.getByRole('button', { name: '預覽差異' }).click();
    await expect(page).toHaveURL(/\/payrolls\/preview\/4/);
    await expect(page.locator('#banner')).toHaveText('以下差異尚未永久生效，請確認後再送出。');
    recordFrontend(
      'API-002-C1',
      'S-1-3',
      'POST',
      '/payrolls/{id}/correction/preview',
      200,
      state.lastPreviewRequest,
      state.lastPreviewResponse || EXAMPLE_PREVIEW
    );
  });

  test('S-1-4 只改計薪方式仍可預覽 @US-1 @S-1-4', async ({ page }) => {
    const state = await installApiMocks(page);
    await page.goto('/payrolls/edit/4');
    await fillExampleCorrection(page, {
      ended_at: '19:25',
      hourly_rate: '260',
      billing_unit_minutes: '15',
      remainder_policy: 'floor',
      effective_from: '2026-08-01',
      reason: '只改計薪方式',
    });
    await page.getByRole('button', { name: '預覽差異' }).click();
    await expect(page).toHaveURL(/\/payrolls\/preview\/4/);
    await expect(page.locator('#banner')).toHaveText('以下差異尚未永久生效，請確認後再送出。');
    recordFrontend(
      'API-002-C1',
      'S-1-4',
      'POST',
      '/payrolls/{id}/correction/preview',
      200,
      state.lastPreviewRequest,
      state.lastPreviewResponse || EXAMPLE_PREVIEW
    );
  });
});
