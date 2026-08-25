const EXAMPLE_FORM = {
  overtime_record_id: 4,
  employee_no: 'A02301',
  employee_name: '陳家豪',
  company_name: '遠峰零售',
  work_date: '2026-08-08',
  started_at: '18:00',
  ended_at: '19:25',
  break_minutes: 0,
  hourly_rate: 240,
  billing_unit_minutes: 30,
  remainder_policy: 'floor',
  payable_minutes: 60,
  overtime_pay: 320,
  effective_from: '2000-01-01',
  reason: '',
};

const EXAMPLE_PREVIEW = {
  token: 'drf_mock_frontend_example_token',
  overtime_record_id: 4,
  expires_at: '2026-08-25 23:59:59',
  before: {
    ended_at: '2026-08-08 19:25:00',
    hourly_rate: 240,
    billing_unit_minutes: 30,
    remainder_policy: 'floor',
    payable_minutes: 60,
    overtime_pay: 320,
  },
  after: {
    ended_at: '2026-08-08 19:50:00',
    hourly_rate: 260,
    billing_unit_minutes: 15,
    remainder_policy: 'floor',
    effective_from: '2026-08-01',
    reason: '客戶補登正確下班時間並調整 8 月計薪資料',
    payable_minutes: 105,
    overtime_pay: 607,
  },
};

const JULY_FORM = {
  overtime_record_id: 2,
  employee_no: 'A02301',
  employee_name: '陳家豪',
  company_name: '遠峰零售',
  work_date: '2026-07-20',
  started_at: '18:00',
  ended_at: '19:25',
  break_minutes: 0,
  hourly_rate: 240,
  billing_unit_minutes: 30,
  remainder_policy: 'floor',
  payable_minutes: 60,
  overtime_pay: 320,
  effective_from: '2000-01-01',
  reason: '',
};

const OTHER_AUG_FORM = {
  overtime_record_id: 6,
  employee_no: 'A02301',
  employee_name: '陳家豪',
  company_name: '遠峰零售',
  work_date: '2026-08-15',
  started_at: '18:00',
  ended_at: '19:10',
  break_minutes: 0,
  hourly_rate: 260,
  billing_unit_minutes: 15,
  remainder_policy: 'floor',
  payable_minutes: 60,
  overtime_pay: 347,
  effective_from: '2026-08-01',
  reason: '',
};

const MONTHLY_AUG = {
  month: '2026-08',
  rows: [
    {
      overtime_record_id: 4,
      payroll_code: 'C023',
      company_name: '遠峰零售',
      employee_no: 'A02301',
      employee_name: '陳家豪',
      work_date: '2026-08-08',
      raw_minutes: 110,
      payable_minutes: 105,
      overtime_pay: 607,
    },
    {
      overtime_record_id: 6,
      payroll_code: 'C023',
      company_name: '遠峰零售',
      employee_no: 'A02301',
      employee_name: '陳家豪',
      work_date: '2026-08-15',
      raw_minutes: 70,
      payable_minutes: 60,
      overtime_pay: 347,
    },
  ],
};

const MONTHLY_EMPTY = {
  month: '2025-01',
  rows: [],
};

module.exports = {
  EXAMPLE_FORM,
  EXAMPLE_PREVIEW,
  JULY_FORM,
  OTHER_AUG_FORM,
  MONTHLY_AUG,
  MONTHLY_EMPTY,
};
