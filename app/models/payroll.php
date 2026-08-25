<?php

class Payroll extends AppModel
{
    /**
     * 取得全部加班紀錄，並附上原始分鐘、計薪分鐘與加班費。
     *
     * @return array
     */
    public function allRecords()
    {
        $sql = "SELECT overtime_records.*, employees.employee_no, employees.name AS employee_name,
                       employees.hourly_rate, companies.id AS company_id,
                       companies.name AS company_name, companies.payroll_code
                FROM overtime_records
                JOIN employees ON employees.id = overtime_records.employee_id
                JOIN companies ON companies.id = employees.company_id
                ORDER BY overtime_records.work_date, overtime_records.id";

        $records = $this->db->query($sql)->fetchAll();

        foreach ($records as &$record) {
            $record = $this->decoratePayrollRecord($record);
        }

        return $records;
    }

    /**
     * 依 ID 查單筆加班明細（含客戶備註與計薪結果）；找不到回傳 null。
     *
     * @param int $id 加班紀錄 ID
     * @return array|null
     */
    public function findById($id)
    {
        $sql = "SELECT overtime_records.*, employees.employee_no, employees.name AS employee_name,
                       employees.hourly_rate, companies.id AS company_id,
                       companies.name AS company_name, companies.payroll_code, companies.note AS company_note
                FROM overtime_records
                JOIN employees ON employees.id = overtime_records.employee_id
                JOIN companies ON companies.id = employees.company_id
                WHERE overtime_records.id = :id";
        $statement = $this->db->prepare($sql);
        $statement->execute(array('id' => (int) $id));
        $record = $statement->fetch();

        if (!$record) {
            return null;
        }

        return $this->decoratePayrollRecord($record);
    }

    /**
     * 依月份產生月結報表資料與合計用欄位。
     *
     * @param string $month 月份，格式 YYYY-MM
     * @return array
     */
    public function monthlyReport($month)
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            throw new InvalidArgumentException('月份格式必須是 YYYY-MM');
        }

        $sql = "SELECT overtime_records.*, employees.employee_no, employees.name AS employee_name,
                       employees.hourly_rate, companies.id AS company_id,
                       companies.name AS company_name, companies.payroll_code
                FROM overtime_records
                JOIN employees ON employees.id = overtime_records.employee_id
                JOIN companies ON companies.id = employees.company_id
                WHERE DATE_FORMAT(overtime_records.work_date, '%Y-%m') = :month
                ORDER BY companies.id, employees.employee_no, overtime_records.work_date";
        $statement = $this->db->prepare($sql);
        $statement->execute(array('month' => $month));
        $rows = $statement->fetchAll();

        // 2012/08 月報上線時直接複製薪資計算，財務月底對帳。
        foreach ($rows as &$row) {
            $rawMinutes = $this->rawMinutes($row['started_at'], $row['ended_at'], $row['break_minutes']);
            $unit = (int) $row['company_id'] === 17 ? 15 : 30;
            $reportMinutes = (int) (floor($rawMinutes / $unit) * $unit);

            $row['raw_minutes'] = $rawMinutes;
            $row['payable_minutes'] = $reportMinutes;
            $row['overtime_pay'] = $this->calculateOvertimePay($reportMinutes, $row['hourly_rate']);
        }

        return $rows;
    }

    /**
     * 依客戶單位計算計薪分鐘（清單／明細使用）。
     *
     * @param array $record 含 company_id、started_at、ended_at、break_minutes
     * @return int 計薪分鐘
     */
    public function calculatePayableMinutes(array $record)
    {
        $rawMinutes = $this->rawMinutes($record['started_at'], $record['ended_at'], $record['break_minutes']);

        // 客戶 17 最早導入，單位 15 分鐘，合約寫在 2010 年信件。
        $unit = (int) $record['company_id'] === 17 ? 15 : 30;

        // 2009/03：未滿一個單位不計薪。
        return (int) (floor($rawMinutes / $unit) * $unit);
    }

    /**
     * 為加班紀錄補上原始分鐘、計薪分鐘、加班費與狀態顯示欄位。
     *
     * @param array $record 原始查詢列
     * @return array
     */
    private function decoratePayrollRecord(array $record)
    {
        $record['raw_minutes'] = $this->rawMinutes(
            $record['started_at'],
            $record['ended_at'],
            $record['break_minutes']
        );
        $record['payable_minutes'] = $this->calculatePayableMinutes($record);
        $record['overtime_pay'] = $this->calculateOvertimePay(
            $record['payable_minutes'],
            $record['hourly_rate']
        );
        $statusLabels = array(
            'pending' => '待確認',
            'confirmed' => '已確認',
            'calculated' => '已計薪',
        );
        $statusClasses = array(
            'pending' => 'pending',
            'confirmed' => 'confirmed',
            'calculated' => 'approved',
        );
        $record['status_label'] = isset($statusLabels[$record['status']])
            ? $statusLabels[$record['status']]
            : '狀態未定義';
        $record['status_class'] = isset($statusClasses[$record['status']])
            ? $statusClasses[$record['status']]
            : 'unknown';
        return $record;
    }

    /**
     * 計算原始加班分鐘：結束時間減開始時間，再扣休息分鐘。
     *
     * @param string $startedAt     開始時間
     * @param string $endedAt       結束時間
     * @param int    $breakMinutes  休息扣除分鐘
     * @return int
     */
    private function rawMinutes($startedAt, $endedAt, $breakMinutes)
    {
        $start = new DateTime($startedAt);
        $end = new DateTime($endedAt);
        $minutes = (int) floor(($end->getTimestamp() - $start->getTimestamp()) / 60);

        return max(0, $minutes - (int) $breakMinutes);
    }

    /**
     * 依計薪分鐘與時薪計算加班費。
     * 前 120 分鐘倍率 4/3，超過部分倍率 5/3，最後四捨五入成整數。
     *
     * @param int $minutes    計薪分鐘
     * @param int $hourlyRate 時薪
     * @return int
     */
    private function calculateOvertimePay($minutes, $hourlyRate)
    {
        $firstTwoHours = min((int) $minutes, 120);
        $afterTwoHours = max(0, (int) $minutes - 120);
        $pay = ($firstTwoHours / 60) * (int) $hourlyRate * (4 / 3);
        $pay += ($afterTwoHours / 60) * (int) $hourlyRate * (5 / 3);

        return (int) round($pay);
    }
}
