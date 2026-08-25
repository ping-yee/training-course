<?php

class ErrorResponder
{
    public static function render(Throwable $exception)
    {
        error_log('[HRM] Unhandled exception: ' . (string) $exception);

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }

        echo self::body();
    }

    public static function body()
    {
        return '<!doctype html>'
            . '<html lang="zh-Hant"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>系統暫時無法使用 - HRM 人事薪資管理系統</title>'
            . '<link rel="stylesheet" href="/css/style.css"></head><body>'
            . '<div class="utility-bar"><div class="page-width utility-inner">'
            . '<span>鋒形科技股份有限公司</span><span>系統服務狀態</span></div></div>'
            . '<header class="system-header"><div class="page-width header-inner"><div>'
            . '<div class="system-name">HRM 人事薪資管理系統</div>'
            . '<div class="system-subtitle">Human Resource Management System</div>'
            . '</div></div></header><div class="page-width workspace"><aside class="side-menu">'
            . '<div class="side-title">系統訊息</div><span>服務狀態</span></aside>'
            . '<main class="main-content"><div class="breadcrumb">首頁 &gt; 系統訊息</div>'
            . '<div class="content-title"><h1>系統暫時無法使用</h1></div>'
            . '<div class="message error-message">系統目前無法完成要求，請稍後再試或聯絡資訊開發部。</div>'
            . '</main></div><footer class="page-width footer">HRM 人事薪資管理系統</footer>'
            . '</body></html>';
    }
}
