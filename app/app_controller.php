<?php

class AppController
{
    protected $viewVars = array();
    protected $layout = 'default';

    /**
     * 把變數傳給 View 使用。
     *
     * @param string $name  變數名稱
     * @param mixed  $value 變數值
     * @return void
     */
    protected function set($name, $value)
    {
        $this->viewVars[$name] = $value;
    }

    /**
     * 渲染指定 View，再套上預設 Layout 輸出頁面。
     *
     * @param string $view View 路徑（例如 home/index）
     * @return void
     */
    protected function render($view)
    {
        $viewFile = APP . '/views/' . $view . '.php';
        $layoutFile = APP . '/views/layouts/' . $this->layout . '.php';

        if (!file_exists($viewFile)) {
            throw new RuntimeException('View not found: ' . $view);
        }

        extract($this->viewVars);
        ob_start();
        require $viewFile;
        $contentForLayout = ob_get_clean();
        require $layoutFile;
    }

    /**
     * 找不到資料時回 404，並顯示錯誤頁訊息。
     *
     * @param string $message 錯誤訊息
     * @return void
     */
    protected function notFound($message)
    {
        http_response_code(404);
        $this->set('pageTitle', '找不到資料');
        $this->set('message', $message);
        $this->render('home/error');
    }
}
