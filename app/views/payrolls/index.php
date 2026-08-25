<div class="content-title">
    <h1>加班薪資明細</h1>
    <span>查詢員工加班與計薪結果</span>
</div>

<form class="query-form" method="get" action="/payrolls">
    <div class="query-row">
        <label for="month">工作月份</label>
        <input id="month" name="month" type="month" value="<?php echo htmlspecialchars($filters['month'], ENT_QUOTES, 'UTF-8'); ?>">
        <label for="company_id">客戶</label>
        <select id="company_id" name="company_id">
            <option value="0">全部客戶</option>
            <?php foreach ($companies as $companyId => $companyName): ?>
                <option value="<?php echo (int) $companyId; ?>"<?php echo (int) $filters['company_id'] === (int) $companyId ? ' selected' : ''; ?>><?php echo htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; ?>
        </select>
        <label for="keyword">員工</label>
        <input id="keyword" name="keyword" type="text" value="<?php echo htmlspecialchars($filters['keyword'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="員工編號或姓名">
        <button type="submit" class="button primary">查詢</button>
        <a class="button" href="/payrolls">清除</a>
    </div>
</form>

<div class="result-info">查詢結果：共 <?php echo count($records); ?> 筆</div>

<div class="panel no-heading">
    <div class="table-scroll">
        <table class="data-table wide-table">
            <thead>
                <tr>
                    <th>工作日</th>
                    <th>客戶代碼</th>
                    <th>客戶名稱</th>
                    <th>員工編號</th>
                    <th>姓名</th>
                    <th>加班起訖</th>
                    <th class="number">休息</th>
                    <th class="number">原始</th>
                    <th class="number">計薪</th>
                    <th class="number">加班費</th>
                    <th>狀態</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $record): ?>
                    <tr data-record-id="<?php echo (int) $record['id']; ?>">
                        <td><?php echo htmlspecialchars($record['work_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($record['payroll_code'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($record['company_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($record['employee_no'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($record['employee_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars(substr($record['started_at'], 11, 5) . '–' . substr($record['ended_at'], 11, 5), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="number"><?php echo (int) $record['break_minutes']; ?></td>
                        <td class="number"><?php echo (int) $record['raw_minutes']; ?></td>
                        <td class="number" data-field="payable-minutes"><?php echo (int) $record['payable_minutes']; ?></td>
                        <td class="number"><?php echo number_format($record['overtime_pay']); ?></td>
                        <td><span class="state <?php echo htmlspecialchars($record['status_class'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($record['status_label'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><a href="/payrolls/view/<?php echo (int) $record['id']; ?>">明細</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$records): ?>
                    <tr><td colspan="12" class="empty">查無符合條件的資料。</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
