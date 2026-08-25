<?php

require_once APP . '/models/payroll.php';
require_once APP . '/libs/csv_exporter.php';

class ReportsController extends AppController
{
    /**
     * 月結報表頁：依月份顯示各筆計薪結果與合計。
     *
     * @return void
     */
    public function monthly()
    {
        $month = isset($_GET['month']) && is_string($_GET['month']) ? $_GET['month'] : '2026-08';
        $payroll = new Payroll();

        try {
            $rows = $payroll->monthlyReport($month);
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            $rows = array();
        }

        $totalMinutes = 0;
        $totalPay = 0;
        foreach ($rows as $row) {
            $totalMinutes += (int) $row['payable_minutes'];
            $totalPay += (int) $row['overtime_pay'];
        }

        $this->set('pageTitle', '月結報表');
        $this->set('month', $month);
        $this->set('rows', $rows);
        $this->set('totalMinutes', $totalMinutes);
        $this->set('totalPay', $totalPay);
        $this->render('reports/monthly');
    }

    /**
     * 匯出指定月份加班計薪 CSV（含 BOM）。
     *
     * @return void
     */
    public function export()
    {
        $month = isset($_GET['month']) && is_string($_GET['month']) ? $_GET['month'] : date('Y-m');
        $payroll = new Payroll();

        try {
            $rows = $payroll->monthlyReport($month);
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            echo 'Invalid month';
            return;
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="overtime-' . $month . '.csv"');
        echo "\xEF\xBB\xBF";
        $output = fopen('php://output', 'w');
        fputcsv($output, array('客戶代碼', '客戶名稱', '員工編號', '姓名', '工作日', '原始分鐘', '計薪分鐘', '加班費'));

        foreach ($rows as $row) {
            fputcsv($output, array(
                CsvExporter::safeCell($row['payroll_code']),
                CsvExporter::safeCell($row['company_name']),
                CsvExporter::safeCell($row['employee_no']),
                CsvExporter::safeCell($row['employee_name']),
                CsvExporter::safeCell($row['work_date']),
                $row['raw_minutes'],
                $row['payable_minutes'],
                $row['overtime_pay'],
            ));
        }

        fclose($output);
    }
}
