const { recordContract } = require('./evidence');
const {
  EXAMPLE_FORM,
  EXAMPLE_PREVIEW,
  JULY_FORM,
  OTHER_AUG_FORM,
  MONTHLY_AUG,
  MONTHLY_EMPTY,
} = require('./fixtures');

const FRONTEND_COMMAND = 'npx playwright test e2e/tests/scenarios';

function parseId(url) {
  const match = String(url).match(/\/(\d+)(?:\?|$)/);
  return match ? Number(match[1]) : null;
}

async function installApiMocks(page, options = {}) {
  const state = {
    forms: {
      4: { ...EXAMPLE_FORM },
      2: { ...JULY_FORM },
      6: { ...OTHER_AUG_FORM },
    },
    lastPreviewRequest: null,
    lastPreviewResponse: null,
    confirmed: false,
    monthly: options.monthly || MONTHLY_AUG,
  };

  await page.route('**/payrolls/correction/**', async (route) => {
    if (route.request().method() !== 'GET') {
      await route.fallback();
      return;
    }
    const id = parseId(route.request().url());
    const body = state.forms[id];
    if (!body) {
      await route.fulfill({
        status: 404,
        contentType: 'application/json',
        body: JSON.stringify({
          error: { code: 'NOT_FOUND', message: 'overtime record not found', details: [] },
        }),
      });
      return;
    }
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify(body),
    });
  });

  await page.route('**/payrolls/correction_preview/**', async (route) => {
    if (route.request().method() !== 'POST') {
      await route.fallback();
      return;
    }
    const requestBody = route.request().postDataJSON();
    state.lastPreviewRequest = requestBody;
    const afterPolicy = requestBody.remainder_policy || 'floor';
    const response = {
      ...EXAMPLE_PREVIEW,
      token: 'drf_mock_' + Date.now(),
      before: { ...EXAMPLE_PREVIEW.before },
      after: {
        ...EXAMPLE_PREVIEW.after,
        ended_at: `2026-08-08 ${requestBody.ended_at}:00`,
        hourly_rate: requestBody.hourly_rate,
        billing_unit_minutes: requestBody.billing_unit_minutes,
        remainder_policy: afterPolicy,
        effective_from: requestBody.effective_from,
        reason: requestBody.reason,
      },
    };
    state.lastPreviewResponse = response;
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify(response),
    });
  });

  await page.route('**/payrolls/correction_confirm/**', async (route) => {
    if (route.request().method() !== 'POST') {
      await route.fallback();
      return;
    }
    state.confirmed = true;
    state.forms[4] = {
      ...EXAMPLE_FORM,
      ended_at: state.lastPreviewRequest?.ended_at || '19:50',
      hourly_rate: state.lastPreviewRequest?.hourly_rate || 260,
      billing_unit_minutes: state.lastPreviewRequest?.billing_unit_minutes || 15,
      remainder_policy: state.lastPreviewRequest?.remainder_policy || 'floor',
      payable_minutes: 105,
      overtime_pay: 607,
      effective_from: state.lastPreviewRequest?.effective_from || '2026-08-01',
      reason: state.lastPreviewRequest?.reason || '',
    };
    state.forms[6] = { ...OTHER_AUG_FORM };
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        overtime_record_id: 4,
        correction_id: 9001,
        confirmed_at: '2026-08-25 12:00:00',
      }),
    });
  });

  await page.route('**/payrolls/correction_cancel/**', async (route) => {
    if (route.request().method() !== 'POST') {
      await route.fallback();
      return;
    }
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        cancelled: true,
        overtime_record_id: 4,
      }),
    });
  });

  await page.route('**/reports/monthly**', async (route) => {
    if (route.request().method() !== 'GET') {
      await route.fallback();
      return;
    }
    const accept = route.request().headers()['accept'] || '';
    if (!accept.includes('application/json')) {
      await route.fallback();
      return;
    }
    const url = new URL(route.request().url());
    const month = url.searchParams.get('month') || '2026-08';
    const body =
      month === '2025-01' || options.emptyMonth === month
        ? { ...MONTHLY_EMPTY, month }
        : { ...state.monthly, month };
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify(body),
    });
  });

  return state;
}

function recordFrontend(contractId, scenarioId, method, apiPath, status, request, response) {
  recordContract('frontend-mock', FRONTEND_COMMAND, {
    contract_id: contractId,
    scenario_id: scenarioId,
    method,
    path: apiPath,
    status,
    request,
    response,
  });
}

async function fillExampleCorrection(page, overrides = {}) {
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

module.exports = {
  installApiMocks,
  recordFrontend,
  fillExampleCorrection,
  EXAMPLE_FORM,
  EXAMPLE_PREVIEW,
  JULY_FORM,
  OTHER_AUG_FORM,
  MONTHLY_AUG,
  MONTHLY_EMPTY,
  FRONTEND_COMMAND,
};
