<div class="content-title">
    <h1>加班資料明細</h1>
    <span>資料編號：OT<?php echo str_pad((string) $record['id'], 8, '0', STR_PAD_LEFT); ?></span>
</div>

<div class="action-bar">
    <a class="button" href="/payrolls">回查詢列表</a>
    <span class="state <?php echo htmlspecialchars($record['status_class'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($record['status_label'], ENT_QUOTES, 'UTF-8'); ?></span>
</div>

<div class="form-section">
    <div class="section-title">員工資料</div>
    <table class="detail-table">
        <tr>
            <th>客戶代碼</th><td><?php echo htmlspecialchars($record['payroll_code'], ENT_QUOTES, 'UTF-8'); ?></td>
            <th>客戶名稱</th><td><?php echo htmlspecialchars($record['company_name'], ENT_QUOTES, 'UTF-8'); ?></td>
        </tr>
        <tr>
            <th>員工編號</th><td><?php echo htmlspecialchars($record['employee_no'], ENT_QUOTES, 'UTF-8'); ?></td>
            <th>員工姓名</th><td><?php echo htmlspecialchars($record['employee_name'], ENT_QUOTES, 'UTF-8'); ?></td>
        </tr>
    </table>
</div>

<div class="form-section">
    <div class="section-title">加班資料</div>
    <table class="detail-table">
        <tr>
            <th>工作日期</th><td><?php echo htmlspecialchars($record['work_date'], ENT_QUOTES, 'UTF-8'); ?></td>
            <th>加班起訖</th><td><?php echo htmlspecialchars($record['started_at'] . ' ～ ' . $record['ended_at'], ENT_QUOTES, 'UTF-8'); ?></td>
        </tr>
        <tr>
            <th>休息扣除</th><td><?php echo (int) $record['break_minutes']; ?> 分鐘</td>
            <th>原始加班</th><td><?php echo (int) $record['raw_minutes']; ?> 分鐘</td>
        </tr>
        <tr>
            <th>計薪分鐘</th><td class="important-number"><?php echo (int) $record['payable_minutes']; ?> 分鐘</td>
            <th>加班費</th><td class="important-number">NT$ <?php echo number_format($record['overtime_pay']); ?></td>
        </tr>
        <tr>
            <th>備註</th><td colspan="3"><?php echo htmlspecialchars($record['note'] !== '' ? $record['note'] : '無', ENT_QUOTES, 'UTF-8'); ?></td>
        </tr>
    </table>
</div>

<div class="form-section">
    <div class="section-title">計薪設定</div>
    <table class="detail-table">
        <tr>
            <th>時薪</th><td>NT$ <?php echo number_format($record['hourly_rate']); ?></td>
            <th>資料狀態</th><td><?php echo htmlspecialchars($record['status_label'], ENT_QUOTES, 'UTF-8'); ?></td>
        </tr>
        <tr>
            <th>客戶設定備註</th><td colspan="3"><?php echo htmlspecialchars($record['company_note'], ENT_QUOTES, 'UTF-8'); ?></td>
        </tr>
    </table>
</div>
