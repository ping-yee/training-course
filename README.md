# HRM 人事薪資管理系統

既有的人事薪資 Web 系統，負責管理多家客戶的員工加班資料、計薪結果與月結報表。

## 技術環境

- PHP 7.4
- Apache 2.4
- 原生 PHP MVC，目錄與命名沿用 CakePHP 1.x 慣例
- MySQL 8.0
- Docker Compose

系統不需要 Composer 或 CakePHP runtime；Web 與 MySQL 都由 Docker Compose 啟動。

## 功能

- 系統首頁與當月加班統計
- 依月份、客戶、員工編號或姓名查詢加班資料
- 單筆加班與計薪明細
- 月結報表
- CSV 匯出

## 啟動

```bash
docker compose up --build -d
```

預設網址：<http://localhost:8088>

如需使用其他連接埠：

```bash
LEGACY_HTTP_PORT=8099 docker compose up --build -d
```

停止環境：

```bash
docker compose down
```

重建 MySQL 系統資料：

```bash
docker compose down -v
docker compose up --build -d
```

## 開發檢查

```bash
docker compose exec legacy-web php tests/run.php
```

檢查範圍包括既有計薪結果、跨日資料、月報獨立計算、頁面輸出邊界，以及共用取整方式變更後的影響範圍。

## 既有限制

- 客戶計薪規則以客戶編號硬編碼在 Model。
- 薪資明細與月報各有一份取整計算。
- 歷史資料重算會使用目前程式邏輯。
- 沒有資料庫遷移機制。
- 系統仍使用 PHP 7.4 與舊式 MVC 結構。

需求變更與影響分析請見 [CHANGE-IMPACT.md](CHANGE-IMPACT.md)。
