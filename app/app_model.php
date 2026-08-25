<?php

class AppModel
{
    protected $db;

    /**
     * 初始化 Model，建立資料庫連線。
     */
    public function __construct()
    {
        $this->db = Database::connection();
    }
}
