<!doctype html>
<html lang="zh-Hant">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> - HRM 人事薪資管理系統</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="utility-bar">
        <div class="page-width utility-inner">
            <span>目前公司：鋒形科技股份有限公司</span>
            <span>登入者：admin　｜　系統日期：2026/08/11　｜　<a href="#">登出</a></span>
        </div>
    </div>
    <header class="system-header">
        <div class="page-width header-inner">
            <div>
                <div class="system-name">HRM 人事薪資管理系統</div>
                <div class="system-subtitle">Human Resource Management System</div>
            </div>
            <div class="version">Version 2.7.18</div>
        </div>
    </header>
    <nav class="main-nav">
        <div class="page-width nav-inner">
            <a href="/">系統首頁</a>
            <span>員工資料</span>
            <span>出勤管理</span>
            <a href="/payrolls">薪資作業</a>
            <a href="/reports/monthly?month=2026-08">報表中心</a>
            <span>系統設定</span>
        </div>
    </nav>
    <div class="page-width workspace">
        <aside class="side-menu">
            <div class="side-title">薪資作業</div>
            <a href="/payrolls">加班薪資明細</a>
            <a href="/reports/monthly?month=2026-08">加班月結報表</a>
            <span>薪資批次計算</span>
            <span>薪資單列印</span>
            <div class="side-title secondary">常用功能</div>
            <a href="/">待辦事項</a>
            <span>操作紀錄</span>
        </aside>
        <main class="main-content">
            <div class="breadcrumb">首頁 &gt; <?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php echo $contentForLayout; ?>
        </main>
    </div>
    <footer class="page-width footer">
        HRM 人事薪資管理系統 2.7.18　｜　系統維護：資訊開發部
    </footer>
</body>
</html>

