<?php

require_once APP . '/models/payroll.php';

class HomeController extends AppController
{
    /**
     * 系統首頁：彙總當月加班筆數、客戶數、員工人數、計薪分鐘與加班費，並顯示最近加班資料。
     *
     * @return void
     */
    public function index()
    {
        $payroll = new Payroll();
        $records = $payroll->allRecords();
        $currentMonth = '2026-08';
        $currentRecords = array_values(array_filter($records, function ($record) use ($currentMonth) {
            return substr($record['work_date'], 0, 7) === $currentMonth;
        }));
        $companyIds = array();
        $employeeIds = array();
        $totalMinutes = 0;
        $totalPay = 0;

        foreach ($currentRecords as $record) {
            $companyIds[$record['company_id']] = true;
            $employeeIds[$record['employee_id']] = true;
            $totalMinutes += (int) $record['payable_minutes'];
            $totalPay += (int) $record['overtime_pay'];
        }

        $recentRecords = array_reverse($currentRecords);

        $this->set('pageTitle', '系統首頁');
        $this->set('currentMonth', $currentMonth);
        $this->set('recordCount', count($currentRecords));
        $this->set('companyCount', count($companyIds));
        $this->set('employeeCount', count($employeeIds));
        $this->set('totalMinutes', $totalMinutes);
        $this->set('totalPay', $totalPay);
        $this->set('recentRecords', array_slice($recentRecords, 0, 5));
        $this->render('home/index');
    }

    /**
     * 顯示系統錯誤頁（固定訊息，不帶技術細節）。
     *
     * @return void
     */
    public function error()
    {
        $this->set('pageTitle', '系統錯誤');
        $this->set('message', '發生未預期的錯誤。');
        $this->render('home/error');
    }
}
