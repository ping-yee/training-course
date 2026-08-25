<div class="content-title">
    <h1>系統首頁</h1>
    <span>上次登入時間：2026/08/11 08:42</span>
</div>

<div class="notice-box">
    <div class="box-title">系統公告</div>
    <ul>
        <li><span class="date">2026/08/10</span> 8 月份薪資結算作業請於 8/25 前完成。</li>
        <li><span class="date">2026/08/01</span> 加班資料異動後，請重新執行月結報表確認。</li>
        <li><span class="date">2026/07/28</span> 系統例行備份時間為每日 02:00–03:00。</li>
    </ul>
</div>

<div class="summary-row">
    <div class="summary-box">
        <div class="summary-label"><?php echo htmlspecialchars($currentMonth, ENT_QUOTES, 'UTF-8'); ?> 加班筆數</div>
        <div class="summary-value"><?php echo (int) $recordCount; ?> 筆</div>
    </div>
    <div class="summary-box">
        <div class="summary-label">涉及客戶／員工</div>
        <div class="summary-value"><?php echo (int) $companyCount; ?> 家／<?php echo (int) $employeeCount; ?> 人</div>
    </div>
    <div class="summary-box">
        <div class="summary-label">計薪分鐘</div>
        <div class="summary-value"><?php echo number_format($totalMinutes); ?> 分鐘</div>
    </div>
    <div class="summary-box">
        <div class="summary-label">加班費合計</div>
        <div class="summary-value">NT$ <?php echo number_format($totalPay); ?></div>
    </div>
</div>

<div class="panel">
    <div class="panel-heading">
        <span>最近加班資料</span>
        <a href="/payrolls?month=<?php echo urlencode($currentMonth); ?>">查詢全部</a>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>工作日</th>
                    <th>客戶</th>
                    <th>員工編號</th>
                    <th>姓名</th>
                    <th class="number">原始分鐘</th>
                    <th class="number">計薪分鐘</th>
                    <th class="number">加班費</th>
                    <th>處理狀態</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentRecords as $record): ?>
                    <tr>
                        <td><a href="/payrolls/view/<?php echo (int) $record['id']; ?>"><?php echo htmlspecialchars($record['work_date'], ENT_QUOTES, 'UTF-8'); ?></a></td>
                        <td><?php echo htmlspecialchars($record['company_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($record['employee_no'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($record['employee_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="number"><?php echo (int) $record['raw_minutes']; ?></td>
                        <td class="number"><?php echo (int) $record['payable_minutes']; ?></td>
                        <td class="number"><?php echo number_format($record['overtime_pay']); ?></td>
                        <td><span class="state <?php echo htmlspecialchars($record['status_class'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($record['status_label'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
