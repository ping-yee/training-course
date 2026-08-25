# 技術可行性研究：加班資料與計薪方式更正功能

**功能分支**: `001-overtime-correction`
**建立日期**: 2026-08-25
**狀態**: 草稿
流程版本: 2

## 決策 1: 延續既有 PHP MVC 單體，不另開 SPA

- **選定**: 在既有 `PHP 7.4` + Apache 原生 MVC（`app/controllers`／`app/models`／`app/views`）內擴充更正流程；頁面維持 server-rendered PHP View，沿用 `app/webroot/css/style.css`；不引入前端 runtime framework，也不另建 REST SPA
- **理由**:
  - 規格要求「現有後台」提供修改／預覽／確認，且不新增帳號權限；與現況對齊成本最低
  - 本期互動為表單填寫、差異對照與確認，不需要 SPA 狀態管理或獨立前端建置鏈
  - 預覽計薪必須與明細／月結同一套後端計算，server-rendered 可強制由伺服器重算，避免前後端公式分歧
- **排除方案**:
  - Vite／React／Vue SPA + REST API：互動複雜度不足、需新增 Node 建置與 API 邊界，超出本期範圍
  - 單頁以 JavaScript 隱藏區塊完成修改／預覽：未落地語意與伺服器重算較難保證，不利驗收

## 決策 2: 更正流程採「修改 → 預覽 → 確認」三段式，預覽以伺服器 Draft 暫存

- **選定**: 於 `PayrollsController` 新增 `edit`／`preview`／`confirm`（必要時含返回修改／中止）；預覽時建立伺服器端 ephemeral draft（含輸入、原資料快照與一次性 token），確認前不永久寫入正式加班／規則資料；使用者中止、離開逾時或 token 失效時**實體刪除** draft，不留作廢列；僅正式確認成功後才寫入永久更正稽核與版本／加班變更；確認採 PRG，並以交易＋原快照比對後一次寫入
- **理由**:
  - 對齊 US2：確認前可見本筆差異；中止或離開不得永久保存本次變更
  - Draft 可防重送與竄改，比純 hidden fields 更能處理預覽後併發變更
  - 預覽差異只針對目前這筆加班；同客戶其他受生效日影響筆數不在預覽列出（確認後由查詢／月結反映）
- **排除方案**:
  - 全部依賴表單 hidden fields 帶入確認：易被竄改，且難判斷預覽後原資料是否已變
  - 僅用 PHP Session 暫存：專案尚無穩健 session 基礎，多分頁／逾時處理較弱
  - 修改當下即寫入再提供「還原」：與「確認前不生效」衝突
  - Draft 中止後只標 cancelled 仍留庫：仍屬永久保存殘跡，與 US2-FR4 衝突

## 決策 3: 以生效日版本表承載員工時薪與客戶計薪方式，並保留更正稽核

- **選定**: 新增 `employee_hourly_rate_versions`（`employee_id`、`effective_from`、`hourly_rate`；唯一鍵 `(employee_id, effective_from)`）與 `company_payroll_rule_versions`（`company_id`、`effective_from`、`billing_unit_minutes`、`remainder_policy`：`floor`／`half_up`／`ceil`；唯一鍵 `(company_id, effective_from)`）。升級時為每名員工／每位客戶各回填一筆基準版本，`effective_from = 2000-01-01`（早於系統既有加班工作日），內容對齊現行 `employees.hourly_rate` 與現行硬編碼規則（客戶 17→15 分＋`floor`，其餘 30 分＋`floor`）。確認寫入時：若該主體已存在相同 `effective_from` 則更新該版本列，否則新增；永久稽核另存於確認後的 `overtime_corrections`（含 `reason`、前後快照、確認時間）。依工作日以 `effective_from <= work_date ORDER BY effective_from DESC LIMIT 1` 選適用規則。確認時可更新目前這筆 `overtime_records` 欄位。第一版不另建完整客戶設定模組 UI。
- **理由**:
  - 現有 `employees.hourly_rate` 無歷史，客戶規則硬編碼在 Model；直接覆寫無法滿足「生效日前結果不變」
  - 基準日固定且早於既有資料，可保證上線後歷史工作日仍命中與現況等價的規則，避免漂移
  - 同日唯一鍵＋確認時更新，避免重疊版本；完整前後值由更正稽核保留
  - 版本表可同時支撐本筆預覽重算、同客戶其他 ≥ 生效日加班在月結的即時反映
- **排除方案**:
  - 只覆寫 `employees.hourly_rate` 與 PHP 硬編碼：歷史月份會被現行邏輯重算，違反 GR-002
  - 建完整客戶／員工設定後台：規格明確本期不做
  - 把規則快照寫死在每筆加班列：月結與後續更正維護成本高，且不利同客戶批量生效
  - 基準日用「最早工作日」動態推導：升級腳本與環境差異較大，不如固定日穩定

## 決策 4: 統一計薪計算器，明細／預覽／月結共用；不改加班費倍率

- **選定**: 將 `calculatePayableMinutes` 與 `monthlyReport` 內重複的單位／取整邏輯收斂為單一計算路徑（可置於 `Payroll` Model 或同層純計算類別，不引入 ORM／獨立 service 層框架）：原始分鐘 → 依生效日規則取單位與 `floor`／`half_up`／`ceil` → 既有前 120 分鐘 `4/3`、超過 `5/3` 倍率 → 金額四捨五入；明細、預覽「修改後」、月結皆呼叫同一路徑
- **理由**:
  - README／現況顯示明細與月報各有一份取整，更正後易不一致
  - 規格禁止調整加班費倍率，計算器只擴充「規則來源」與「三種未滿單位處理」，倍率維持現況
  - 單一路徑讓 US3「既有月結查詢即看到更新」自然成立，無需重跑按鈕
- **排除方案**:
  - 只改明細計算、月報暫緩：會造成對帳不一致，違反 US3
  - 引入 ORM 或獨立 microservice 計薪：超出 PHP 7.4 既有 MVC 與「無 Composer」約束
  - 前端 JS 自行預覽金額：與後端／月結公式易分歧

## 決策 5: Schema 以 v2 可重跑升級腳本演進，並同步更新初始化 SQL

- **選定**: 因無 migration 工具且既有 Docker volume 不會重跑 `schema.sql`，新增可重跑的 `v1→v2` 升級腳本（建版本表、回填基準時薪／基準計薪規則、最後更新 `schema_metadata.version=2`）；同時更新 `app/config/schema.sql`／`seed.sql` 供新 volume 直接進 v2；上線採「程式先相容 → 備份升級 → 驗證」
- **理由**:
  - 只改初始化 SQL 無法升級已存在的 MySQL volume
  - 基準回填（客戶 17→15 分 floor、其餘 30 分 floor；員工現況時薪）可避免上線瞬間歷史結果漂移
  - 冪等升級腳本可從中斷處續跑，符合 MySQL DDL 隱含提交限制
- **排除方案**:
  - 要求所有環境 `docker compose down -v` 重建：會清空既有資料，不適合作為唯一升級路徑
  - 引入完整 migration 框架（Phinx 等）：需 Composer，偏離現況技術約束
  - 不做資料表、繼續硬編碼：無法表達生效日與三種取整

## 決策 6: 前端瀏覽器端對端測試採用 Playwright

- **選定**: 既有專案無瀏覽器測試套件且 `tests/` 目前為空；前端瀏覽器端對端測試採用 `@playwright/test`，開啟 `http://localhost:8088` 執行期 PHP 頁面。前端 Scenario（薄切片）依 `api-plan.md` 可機械驗證契約建立 API Mock，讓 UI 流程與契約可獨立紅綠；整合（完全端對端 User Story）才停用 Mock，連真 PHP＋測試 MySQL（以 seed／測試資料隔離）。後端計算／交易／生效日查詢以 `docker compose exec legacy-web php tests/run.php` 重建並涵蓋；Playwright 獨立於 PHP runtime
- **理由**:
  - US1／US2 需驗證跨頁表單、確認前未落地、返回／中止、確認後月結可見，必須真瀏覽器證據
  - 薄切片先 Mock 契約，可與後端實作並行、縮小前端失敗面；真串接風險留在整合閘門一次驗收
  - 無既有 Cypress／Playwright 投資可沿用；新 Web 互動依規則推薦 Playwright
  - 計算邊界與交易原子性更適合 PHP 單元／整合測試，避免 E2E 窮舉公式
- **排除方案**:
  - 僅手動 quickstart：不可重複，無法當回歸閘門
  - 只用 PHPUnit／自寫 PHP 測試取代瀏覽器：無法證明頁面流程與 DOM 可見結果
  - Cypress：亦可；本專案無既有投資，採 Playwright 作為新套件預設
  - 前端 Scenario 與整合皆不 Mock、一律連真後端：前後端無法並行切片，UI 失敗常被後端未就緒淹沒

## 決策 7: 整合面無外部系統；以 Docker Compose 作為唯一執行與驗證環境

- **選定**: 不串接第三方 API／訊息佇列／獨立重跑服務；確認後依賴既有月結查詢即時計算反映結果。開發與驗證統一使用既有 `docker compose`（`legacy-web` + MySQL 8，預設 `localhost:8088`）
- **理由**:
  - 規格與現況皆為單一後台 Web＋MySQL；無外部整合需求
  - 與 README 啟動方式一致，利於重現客服範例資料
- **排除方案**:
  - 新增非同步重算 Job／重跑按鈕：規格已拍板沿用既有月結查詢
  - 本機直接 PHP／MySQL 雙軌環境：增加與 Docker 差異風險，第一版不採用

## 假設

- 操作者為既有後台使用者；本期不實作登入／RBAC（對齊 GR-003）
- `employees.hourly_rate` 於 v2 過渡期可保留作相容或顯示快取，查詢真相以版本表為準；後續再決定是否移除
- 四捨五入（`half_up`）採正分鐘 half-up；與金額最終 `round()` 分開，細節由 data／實作測試固定
- 預覽 draft 為 ephemeral：中止／逾時實體刪除；僅確認成功才寫入永久 `overtime_corrections` 稽核
- 併發衝突時要求使用者重新預覽；第一版不做自動合併
- Playwright 設定與瀏覽器依賴放在 repo 測試工具鏈，不污染 `php:7.4-apache` 執行映像
- 上游 `spec.md` 無未關 `[NEEDS CLARIFICATION]`；本檔亦無高影響未決需標記
