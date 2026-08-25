const { test, expect } = require('@playwright/test');

test('smoke @smoke opens overtime list', async ({ page }) => {
  const response = await page.goto('/payrolls');
  expect(response.ok()).toBeTruthy();
  await expect(page.getByRole('heading', { name: '加班薪資明細' })).toBeVisible();
});
