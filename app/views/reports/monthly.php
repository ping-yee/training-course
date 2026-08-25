<div class="content-title">
    <h1>加班月結報表</h1>
    <span>報表編號：PR-OT-001</span>
</div>

<form class="query-form" method="get" action="/reports/monthly">
    <div class="query-row">
        <label for="month">計薪月份</label>
        <input id="month" name="month" type="month" value="<?php echo htmlspecialchars($month, ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit" class="button primary">產生報表</button>
        <a class="button" href="/reports/export?month=<?php echo urlencode($month); ?>">匯出 CSV</a>
    </div>
</form>

<div class="report-meta">
    <span>計薪月份：<?php echo htmlspecialchars($month, ENT_QUOTES, 'UTF-8'); ?></span>
    <span>產生時間：2026/08/11 12:00</span>
    <span>資料筆數：<?php echo count($rows); ?></span>
</div>

<div class="panel no-heading">
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>客戶代碼</th>
                    <th>客戶名稱</th>
                    <th>員工編號</th>
                    <th>姓名</th>
                    <th>工作日</th>
                    <th class="number">原始分鐘</th>
                    <th class="number">計薪分鐘</th>
                    <th class="number">加班費</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr data-record-id="<?php echo (int) $row['id']; ?>">
                        <td><?php echo htmlspecialchars($row['payroll_code'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($row['company_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($row['employee_no'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($row['employee_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($row['work_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="number"><?php echo (int) $row['raw_minutes']; ?></td>
                        <td class="number" data-field="payable-minutes"><?php echo (int) $row['payable_minutes']; ?></td>
                        <td class="number"><?php echo number_format($row['overtime_pay']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="8" class="empty">此月份無資料。</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="6">合計</th>
                    <th class="number"><?php echo number_format($totalMinutes); ?></th>
                    <th class="number">NT$ <?php echo number_format($totalPay); ?></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

