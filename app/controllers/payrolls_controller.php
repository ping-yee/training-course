<?php

require_once APP . '/models/payroll.php';

class PayrollsController extends AppController
{
    /**
     * 加班薪資清單：依月份、客戶、關鍵字篩選並顯示紀錄。
     *
     * @return void
     */
    public function index()
    {
        $payroll = new Payroll();
        $allRecords = $payroll->allRecords();
        $monthInput = isset($_GET['month']) && is_string($_GET['month']) ? $_GET['month'] : '';
        $companyInput = isset($_GET['company_id']) && is_string($_GET['company_id']) ? $_GET['company_id'] : '0';
        $keywordInput = isset($_GET['keyword']) && is_string($_GET['keyword']) ? $_GET['keyword'] : '';
        $filters = array(
            'month' => substr($monthInput, 0, 7),
            'company_id' => (int) $companyInput,
            'keyword' => trim(mb_substr($keywordInput, 0, 40, 'UTF-8')),
        );
        $companies = array();

        foreach ($allRecords as $record) {
            $companies[$record['company_id']] = $record['company_name'];
        }

        $records = array_values(array_filter($allRecords, function ($record) use ($filters) {
            if ($filters['month'] !== '' && substr($record['work_date'], 0, 7) !== $filters['month']) {
                return false;
            }

            if ($filters['company_id'] > 0 && (int) $record['company_id'] !== $filters['company_id']) {
                return false;
            }

            if ($filters['keyword'] !== '') {
                $target = $record['employee_no'] . ' ' . $record['employee_name'];
                if (mb_stripos($target, $filters['keyword'], 0, 'UTF-8') === false) {
                    return false;
                }
            }

            return true;
        }));

        asort($companies);
        $this->set('pageTitle', '加班薪資明細');
        $this->set('records', $records);
        $this->set('filters', $filters);
        $this->set('companies', $companies);
        $this->render('payrolls/index');
    }

    /**
     * 單筆加班明細頁；找不到資料時回 404。
     *
     * @param int|null $id 加班紀錄 ID
     * @return void
     */
    public function view($id = null)
    {
        $payroll = new Payroll();
        $record = $payroll->findById((int) $id);

        if (!$record) {
            $this->notFound('找不到指定的加班紀錄。');
            return;
        }

        $this->set('pageTitle', '加班資料明細');
        $this->set('record', $record);
        $this->render('payrolls/view');
    }
}
