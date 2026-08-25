# 系統分析：加班資料與計薪方式更正功能

**功能分支**: `001-overtime-correction`
**建立日期**: 2026-08-25
**狀態**: 草稿
流程版本: 2

## 摘要

### 規格功能概述

本功能在既有 HRM 後台提供加班資料與計薪方式更正：使用者可從加班薪資明細進入修改頁，調整加班起迄／休息扣除、員工時薪、客戶計薪單位、未滿單位處理（向下捨去／四捨五入／進位）、生效日與更正原因；先預覽目前這筆的前後差異，確認後才永久生效。員工時薪只套用該員工、計薪方式套用該客戶，並依同一生效日分界；生效日前結果不變，確認後同範圍 ≥ 生效日資料於後續查詢與既有月結報表反映。不新增帳號權限、不另建完整客戶設定模組、不調整加班費倍率、不新增月結重跑按鈕。

### 技術選型概述

技術選型延續既有 `PHP 7.4` 原生 MVC 單體與 `MySQL 8`：server-rendered 修改／預覽／確認頁；以生效日版本表承載時薪與客戶計薪規則，並以 draft→confirm 交易寫入；明細／預覽／月結共用單一計薪計算路徑；schema 以 v2 可重跑升級腳本演進。瀏覽器端對端採 Playwright：前端 Scenario 依 `api-plan` 契約做 API Mock 薄切片；整合（完全端對端）才停用 Mock 並連真 PHP＋測試 MySQL。後端計算與交易以 PHP `tests/run.php` 補齊。細節決策見同 package 的 `system-analyze/technical-research.md`。

## 技術背景

### 使用語言／版本

- Backend／View：PHP 7.4（既有 `php:7.4-apache`）
- 資料庫：MySQL 8.0
- 前端瀏覽器測試工具鏈：Node.js（僅 Playwright 開發／CI 依賴；不進入 PHP runtime）

### 主要依賴

- 執行期：既有 Apache rewrite、PDO MySQL、mbstring；無 Composer／ORM
- 資料：MySQL 8 InnoDB 表（含新增生效日版本表與更正稽核表）
- 測試：`@playwright/test`（瀏覽器 Scenario）；PHP `tests/run.php`（計算／整合）

### 資料儲存

- MySQL 8（Docker Compose 服務）
- 既有：`companies`、`employees`、`overtime_records`、`schema_metadata`
- 新增：員工時薪版本、客戶計薪規則版本、確認後永久更正稽核表，以及預覽用 ephemeral draft（中止／逾時刪除；細節見後續 `DDL.md`）

### 測試環境

- 前端瀏覽器端對端：Playwright 開啟 `http://localhost:8088` 執行期 PHP 頁面；前端 Scenario 依 `api-plan.md` 契約案例建立 API Mock 做薄切片；整合（完全端對端）停用 Mock，連真後端＋測試 MySQL
- Backend：`docker compose exec legacy-web php tests/run.php`（重建並涵蓋計薪、生效日、交易）
- 規格層：後續 `e2e-test-plan.md` 作為端到端情境來源

### 開發平台

- Docker Compose 本機開發（預設 `localhost:8088`）
- 現代 evergreen 瀏覽器操作後台頁面

### 專案類型

- 既有 Web application（PHP MVC 單體）
- 非前後端分離 monorepo；在既有 `app/` 樹擴充

### 效能目標

- 單筆更正的修改／預覽／確認在一般後台操作體感內完成（約數秒內反映於 UI；實作暫定）
- 月結查詢在既有資料量下維持可接受回應；規則查詢依賴 `(subject_id, effective_from)` 索引
- 單後台作業情境；不要求高併發

### 技術約束

- 維持 PHP 7.4 與舊式 MVC；不以 ORM／Composer 重寫
- 不新增帳號、角色或權限控管
- 不另建完整客戶設定模組；不調整加班費倍率
- 無正式 migration 框架；既有 volume 需可重跑升級腳本
- 預覽計算必須由伺服器執行，不得只靠前端公式

### 實作規模／範圍

- 單一後台功能增量：更正流程頁面、計薪規則資料化、計算路徑統一、schema v2
- 資料量：多家客戶、員工與加班列的既有教學／對帳規模
- 驗證以遠峰零售 C023／A02301／2026-08-08 範例為主，功能適用一般客戶與員工

## 專案結構

### 文件（本功能）

```text
specs/001-overtime-correction/
├── plan.md                          # 本檔（技術研究後總覽）
├── spec.md                          # 功能規格（/specify）
├── spec-mapping-checklist.md        # specify 語意映射
├── e2e-test-plan.md                 # E2E 測試計畫（後續）
├── system-analyze/
│   ├── technical-research.md        # 技術可行性研究
│   ├── data-plan.md                 # 資料實體合約（後續）
│   ├── DDL.md                       # ERD／DDL（後續）
│   ├── api-plan.md                  # HTTP／Controller 合約（後續）
│   └── ui-plan.md                   # UI 合約與靜態雛形（後續）
└── task-plan/                       # 實作計畫（後續）
```

### 原始碼（儲存庫根目錄）

```text
app/
├── config/
│   ├── schema.sql                   # 初始化 schema（將同步至 v2）
│   ├── seed.sql
│   └── bootstrap.php
├── controllers/
│   ├── payrolls_controller.php      # 擴充 edit／preview／confirm
│   ├── reports_controller.php       # 既有月結（沿用查詢）
│   └── home_controller.php
├── models/
│   ├── payroll.php                  # 查詢／報表；統一計薪計算入口
│   └── payroll_correction.php       # 更正上下文、draft、確認交易（新增）
├── views/
│   ├── layouts/default.php
│   ├── payrolls/
│   │   ├── index.php
│   │   ├── view.php                 # 既有明細；加入更正入口
│   │   ├── edit.php                 # 修改頁（新增）
│   │   └── preview.php              # 預覽頁（新增）
│   ├── reports/monthly.php          # 既有月結核對
│   └── home/
├── libs/
│   ├── database.php                 # PDO
│   ├── dispatcher.php
│   └── ...
├── webroot/
│   ├── index.php
│   └── css/style.css
└── app_controller.php
app/config/migrations/               # v1→v2 可重跑升級腳本（新增，路徑實作可微調）
compose.yaml
Dockerfile
tests/
├── run.php                          # 後端計算／整合測試入口（重建）
└── ...
e2e/                                 # Playwright 設定與 Scenario（新增於 repo 根或約定目錄）
├── playwright.config.js
└── tests/
```

### 結構決策

- 延續既有 PHP MVC 單體，不另開 `backend/`＋`frontend/` monorepo 或 SPA
- 以 Controller（HTTP／導頁）與 Model（資料存取、draft／確認交易、計薪計算）分層；View 只負責呈現
- 不引入 ORM、Composer service 層或獨立計薪 microservice；計算邏輯收斂在 Model／同層純 PHP 類別
- 前端為 server-rendered PHP View＋既有 CSS；瀏覽器測試以 Playwright 外掛於 repo，不改 PHP 執行映像相依
