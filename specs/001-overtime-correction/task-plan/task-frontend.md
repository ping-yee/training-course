# 實作計畫（前端）：加班資料與計薪方式更正功能

流程版本: 2
功能分支: `001-overtime-correction`
建立日期: 2026-08-25
狀態: 完成

---

## 1. 規格閱讀

- [x] 讀取 `spec.md`、`e2e-test-plan.md`、`plan.md`、`system-analyze/ui-plan.md`、`api-plan.md`、`technical-research.md`

```bash
ls specs/001-overtime-correction specs/001-overtime-correction/system-analyze
```

---

## 2. 環境建立

### 2.1 執行環境
- [x] 既有 PHP MVC 執行期由 Docker 提供（`http://localhost:8088`）
- [x] 前端 Scenario 觀測執行期頁面，不要把 `system-analyze/ui/*.html` 當測試入口

### 2.2 Playwright 基建
- [x] 於 repo 安裝並設定 `@playwright/test`（對齊 technical-research）
- [x] 提供 Scenario API Mock（依 `api-plan.md`）、`--grep` User Story／Scenario、trace、以及完全端對端停用 Mock 命令
- [x] 測試執行時輸出前端契約證據 JSON
- [x] 最小 smoke：`npx playwright test e2e/tests/smoke`
- [x] 本節不可做出更正表單完整業務流程

---

## 3. User Story 實作計劃

### US-1 在現有後台更正加班資料與計薪方式（優先級：P1）

#### AC / Edge

- AC-1-1 以遠峰零售 A02301／2026-08-08 完成欄位調整並可進入預覽
- AC-1-2 可選擇向下捨去／四捨五入／直接進位作為本次輸入
- Edge-1-1 只改加班時間仍可進入預覽
- Edge-1-2 只改計薪方式仍可進入預覽

#### S-1-1 送出遠峰零售範例更正並取得預覽

- [x] `/tdd-e2e-red` — S-1-1 送出遠峰零售範例更正並取得預覽:
  - 受測行為：
    - 前置：執行期已開啟加班明細（Mock 回傳範例現值）
    - 打：明細進入更正頁，填範例欄位並送出預覽
    - 看：執行期預覽頁對照區（不是 system-analyze/ui/*.html）
    - 期望：看到本筆修改前／後差異
    - 文案：以下差異尚未永久生效，請確認後再送出。
    - 還沒做時：明細尚無更正入口或無法進入預覽
  - 契約案例：API-001-C1, API-002-C1
- [x] `/tdd-e2e-green` — S-1-1:
  - 實作計畫：
    - 接上明細更正入口、修改頁表單與預覽導頁；Mock GET correction 與 POST preview
    - 本則不驗證：確認／中止、真實 DB 寫入
- [x] `/tdd-e2e-refactor` — S-1-1:
  - 整理範圍：
    - 只整理本則修改→預覽頁面與請求封裝
    - 不准擴到確認／中止、真實 DB 寫入
- [x] `User Story 層內全綠閘門` — S-1-1:
  - 累積測試：`npx playwright test e2e/tests/scenarios --grep US-1`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-1 --scenario S-1-1 --contract-id API-001-C1 --contract-id API-002-C1 --require-source frontend-mock`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-1-2 接受三種未滿單位處理選項

- [x] `/tdd-e2e-red` — S-1-2 接受三種未滿單位處理選項:
  - 受測行為：
    - 前置：執行期已開啟更正修改頁
    - 打：選擇三種未滿單位處理之一並送出預覽
    - 看：執行期預覽頁對照列
    - 期望：進入預覽且顯示所選未滿單位處理
    - 文案：預覽對照列顯示所選未滿單位處理
    - 還沒做時：修改頁缺少三種選項
  - 契約案例：API-002-C1
- [x] `/tdd-e2e-green` — S-1-2:
  - 實作計畫：
    - 修改頁提供三種選項並帶入 preview Mock
    - 本則不驗證：真實計薪精度以外後端細節
- [x] `/tdd-e2e-refactor` — S-1-2:
  - 整理範圍：
    - 只整理本則選項欄位與送出參數
    - 不准擴到真實計薪精度以外後端細節
- [x] `User Story 層內全綠閘門` — S-1-2:
  - 累積測試：`npx playwright test e2e/tests/scenarios --grep US-1`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-1 --scenario S-1-2 --contract-id API-002-C1 --require-source frontend-mock`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-1-3 只改加班時間仍可預覽

- [x] `/tdd-e2e-red` — S-1-3 只改加班時間仍可預覽:
  - 受測行為：
    - 前置：執行期已開啟更正修改頁
    - 打：只改加班結束時間並送出預覽
    - 看：執行期預覽頁
    - 期望：成功進入預覽頁
    - 文案：以下差異尚未永久生效，請確認後再送出。
    - 還沒做時：前端阻擋未同時改計薪方式
  - 契約案例：API-002-C1
- [x] `/tdd-e2e-green` — S-1-3:
  - 實作計畫：
    - 前端允許只改時間送出並進預覽
    - 本則不驗證：後端版本表寫入
- [x] `/tdd-e2e-refactor` — S-1-3:
  - 整理範圍：
    - 只整理本則前端驗證邏輯
    - 不准擴到後端版本表寫入
- [x] `User Story 層內全綠閘門` — S-1-3:
  - 累積測試：`npx playwright test e2e/tests/scenarios --grep US-1`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-1 --scenario S-1-3 --contract-id API-002-C1 --require-source frontend-mock`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-1-4 只改計薪方式仍可預覽

- [x] `/tdd-e2e-red` — S-1-4 只改計薪方式仍可預覽:
  - 受測行為：
    - 前置：執行期已開啟更正修改頁
    - 打：只改計薪相關欄位並送出預覽
    - 看：執行期預覽頁
    - 期望：成功進入預覽頁
    - 文案：以下差異尚未永久生效，請確認後再送出。
    - 還沒做時：前端要求必須改時間
  - 契約案例：API-002-C1
- [x] `/tdd-e2e-green` — S-1-4:
  - 實作計畫：
    - 前端允許只改計薪方式送出
    - 本則不驗證：真實持久化
- [x] `/tdd-e2e-refactor` — S-1-4:
  - 整理範圍：
    - 只整理本則前端驗證邏輯
    - 不准擴到真實持久化
- [x] `User Story 層內全綠閘門` — S-1-4:
  - 累積測試：`npx playwright test e2e/tests/scenarios --grep US-1`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-1 --scenario S-1-4 --contract-id API-002-C1 --require-source frontend-mock`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

- [x] `User Story 完成閘門` — US-1:
  - User Story 測試：`npx playwright test e2e/tests/scenarios --grep US-1`
  - 全層回歸：`npx playwright test e2e/tests/scenarios`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-1 --require-source frontend-mock`

---

### US-2 預覽本筆差異後再正式確認變更（優先級：P2）

#### AC / Edge

- AC-2-1 預覽顯示本筆前後差異且不列其他加班
- AC-2-2 確認後永久生效
- AC-2-3 中止則不保存
- Edge-2-2 未確認離開不得當成已生效
- Edge-G-1 生效日前結果維持不變
- Edge-G-2 確認後同範圍其他加班查詢依新規

#### S-2-1 預覽只含目前這筆加班差異

- [x] `/tdd-e2e-red` — S-2-1 預覽只含目前這筆加班差異:
  - 受測行為：
    - 前置：使用者已對目前這筆送出預覽（Mock）
    - 打：查看預覽頁
    - 看：執行期預覽對照表
    - 期望：只顯示本筆前後差異，無其他加班列
    - 文案：以下差異尚未永久生效，請確認後再送出。
    - 還沒做時：預覽頁渲染多筆加班
  - 契約案例：API-002-C3
- [x] `/tdd-e2e-green` — S-2-1:
  - 實作計畫：
    - 預覽頁只綁定本筆 Mock 資料渲染
    - 本則不驗證：確認寫入
- [x] `/tdd-e2e-refactor` — S-2-1:
  - 整理範圍：
    - 只整理本則預覽渲染
    - 不准擴到確認寫入
- [x] `User Story 層內全綠閘門` — S-2-1:
  - 累積測試：`npx playwright test e2e/tests/scenarios --grep US-2`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-2 --scenario S-2-1 --contract-id API-002-C3 --require-source frontend-mock`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-2-2 確認後永久生效

- [x] `/tdd-e2e-red` — S-2-2 確認後永久生效:
  - 受測行為：
    - 前置：執行期預覽頁已顯示本筆差異
    - 打：按下確認變更
    - 看：執行期明細頁提示區
    - 期望：回到明細並提示更正已生效
    - 文案：更正已生效
    - 還沒做時：預覽頁沒有確認按鈕或確認後無提示
  - 契約案例：API-003-C1
- [x] `/tdd-e2e-green` — S-2-2:
  - 實作計畫：
    - 確認呼叫 Mock confirm 並導回明細成功態
    - 本則不驗證：資料庫列內容
- [x] `/tdd-e2e-refactor` — S-2-2:
  - 整理範圍：
    - 只整理本則確認導頁與提示
    - 不准擴到資料庫列內容
- [x] `User Story 層內全綠閘門` — S-2-2:
  - 累積測試：`npx playwright test e2e/tests/scenarios --grep US-2`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-2 --scenario S-2-2 --contract-id API-003-C1 --require-source frontend-mock`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-2-3 中止後不永久保存

- [x] `/tdd-e2e-red` — S-2-3 中止後不永久保存:
  - 受測行為：
    - 前置：執行期預覽頁已顯示本筆差異
    - 打：按下中止更正
    - 看：執行期明細頁提示區與欄位
    - 期望：回到明細並提示已取消，資料未變更
    - 文案：已取消本次更正，資料未變更
    - 還沒做時：預覽頁沒有中止按鈕
  - 契約案例：API-004-C1
- [x] `/tdd-e2e-green` — S-2-3:
  - 實作計畫：
    - 中止呼叫 Mock cancel 並導回明細取消態
    - 本則不驗證：draft 表是否實體刪除
- [x] `/tdd-e2e-refactor` — S-2-3:
  - 整理範圍：
    - 只整理本則中止導頁與提示
    - 不准擴到draft 表是否實體刪除
- [x] `User Story 層內全綠閘門` — S-2-3:
  - 累積測試：`npx playwright test e2e/tests/scenarios --grep US-2`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-2 --scenario S-2-3 --contract-id API-004-C1 --require-source frontend-mock`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-2-4 未確認離開後資料未生效

- [x] `/tdd-e2e-red` — S-2-4 未確認離開後資料未生效:
  - 受測行為：
    - 前置：已進入預覽但尚未確認
    - 打：返回明細且未確認
    - 看：執行期明細欄位
    - 期望：明細仍顯示預覽前資料，無已生效提示
    - 文案：（無更正已生效提示）
    - 還沒做時：進入預覽後明細已被改寫
  - 契約案例：API-001-C3
- [x] `/tdd-e2e-green` — S-2-4:
  - 實作計畫：
    - 未確認返回時重新載入預覽前現值 Mock
    - 本則不驗證：token 逾時清理實作
- [x] `/tdd-e2e-refactor` — S-2-4:
  - 整理範圍：
    - 只整理本則返回路徑
    - 不准擴到token 逾時清理實作
- [x] `User Story 層內全綠閘門` — S-2-4:
  - 累積測試：`npx playwright test e2e/tests/scenarios --grep US-2`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-2 --scenario S-2-4 --contract-id API-001-C3 --require-source frontend-mock`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-2-5 生效日前的加班結果維持不變

- [x] `/tdd-e2e-red` — S-2-5 生效日前的加班結果維持不變:
  - 受測行為：
    - 前置：已完成生效日 2026-08-01 的更正確認（Mock）
    - 打：查看工作日在 2026-07 的加班明細
    - 看：執行期明細計薪分鐘與加班費
    - 期望：畫面數值與更正前相同
    - 文案：明細數值維持更正前
    - 還沒做時：7 月明細顯示成新規結果
  - 契約案例：API-001-C3
- [x] `/tdd-e2e-green` — S-2-5:
  - 實作計畫：
    - 7 月明細頁使用維持舊結果的 Mock／顯示
    - 本則不驗證：版本表列內容
- [x] `/tdd-e2e-refactor` — S-2-5:
  - 整理範圍：
    - 只整理本則 7 月明細呈現
    - 不准擴到版本表列內容
- [x] `User Story 層內全綠閘門` — S-2-5:
  - 累積測試：`npx playwright test e2e/tests/scenarios --grep US-2`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-2 --scenario S-2-5 --contract-id API-001-C3 --require-source frontend-mock`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-2-6 確認後同範圍其他加班於查詢可見新規

- [x] `/tdd-e2e-red` — S-2-6 確認後同範圍其他加班於查詢可見新規:
  - 受測行為：
    - 前置：已確認客戶計薪方式變更（Mock）
    - 打：打開同客戶另一筆不早於生效日的加班明細
    - 看：執行期明細計薪結果
    - 期望：顯示依新計薪方式的結果
    - 文案：顯示新規計算後的計薪分鐘／加班費
    - 還沒做時：其他加班明細仍顯示舊規則
  - 契約案例：API-001-C3
- [x] `/tdd-e2e-green` — S-2-6:
  - 實作計畫：
    - 其他明細頁顯示新規 Mock 結果
    - 本則不驗證：預覽頁是否列出該筆
- [x] `/tdd-e2e-refactor` — S-2-6:
  - 整理範圍：
    - 只整理本則其他明細呈現
    - 不准擴到預覽頁是否列出該筆
- [x] `User Story 層內全綠閘門` — S-2-6:
  - 累積測試：`npx playwright test e2e/tests/scenarios --grep US-2`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-2 --scenario S-2-6 --contract-id API-001-C3 --require-source frontend-mock`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

- [x] `User Story 完成閘門` — US-2:
  - User Story 測試：`npx playwright test e2e/tests/scenarios --grep US-2`
  - 全層回歸：`npx playwright test e2e/tests/scenarios`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-2 --require-source frontend-mock`

---

### US-3 以既有月結報表核對更正後結果（優先級：P3）

#### AC / Edge

- AC-3-1 選擇 2026-08 即可看到更新後結果且無需重跑按鈕
- Edge-3-1 無加班月份維持可理解空結果

#### S-3-1 月結查詢反映已生效更正

- [x] `/tdd-e2e-red` — S-3-1 月結查詢反映已生效更正:
  - 受測行為：
    - 前置：範例 8 月已更正確認（Mock 月結）
    - 打：進入月結報表並查詢 2026-08
    - 看：執行期月結表格與操作區
    - 期望：顯示更新後結果且無重新產生按鈕
    - 文案：選擇月份後查詢即可看到已生效的更正結果，無需另外重新產生。
    - 還沒做時：仍顯示更正前金額或出現重跑按鈕
  - 契約案例：API-005-C1
- [x] `/tdd-e2e-green` — S-3-1:
  - 實作計畫：
    - 月結頁查詢 Mock monthly；不提供重跑按鈕
    - 本則不驗證：CSV 匯出
- [x] `/tdd-e2e-refactor` — S-3-1:
  - 整理範圍：
    - 只整理本則月結查詢 UI
    - 不准擴到CSV 匯出
- [x] `User Story 層內全綠閘門` — S-3-1:
  - 累積測試：`npx playwright test e2e/tests/scenarios --grep US-3`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-3 --scenario S-3-1 --contract-id API-005-C1 --require-source frontend-mock`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-3-2 無加班月份回傳可理解空結果

- [x] `/tdd-e2e-red` — S-3-2 無加班月份回傳可理解空結果:
  - 受測行為：
    - 前置：某月份沒有加班（Mock 空 rows）
    - 打：查詢該月份月結
    - 看：執行期空狀態文案
    - 期望：顯示此月份沒有加班資料
    - 文案：此月份沒有加班資料。
    - 還沒做時：空月份無可理解提示
  - 契約案例：API-005-C1
- [x] `/tdd-e2e-green` — S-3-2:
  - 實作計畫：
    - 月結頁處理空 rows 顯示空狀態
    - 本則不驗證：其他月份資料
- [x] `/tdd-e2e-refactor` — S-3-2:
  - 整理範圍：
    - 只整理本則空狀態 UI
    - 不准擴到其他月份資料
- [x] `User Story 層內全綠閘門` — S-3-2:
  - 累積測試：`npx playwright test e2e/tests/scenarios --grep US-3`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-3 --scenario S-3-2 --contract-id API-005-C1 --require-source frontend-mock`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

- [x] `User Story 完成閘門` — US-3:
  - User Story 測試：`npx playwright test e2e/tests/scenarios --grep US-3`
  - 全層回歸：`npx playwright test e2e/tests/scenarios`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-frontend.json --user-story US-3 --require-source frontend-mock`

---

## 4. 進度總覽

| User Story | Scenario | Red | Green | Refactor | 層內全綠 |
| --- | --- | --- | --- | --- | --- |
| US-1 | S-1-1 | 待執行 | 待執行 | 待執行 | 待執行 |
| US-1 | S-1-2 | 待執行 | 待執行 | 待執行 | 待執行 |
| US-1 | S-1-3 | 待執行 | 待執行 | 待執行 | 待執行 |
| US-1 | S-1-4 | 待執行 | 待執行 | 待執行 | 待執行 |
| US-2 | S-2-1 | 待執行 | 待執行 | 待執行 | 待執行 |
| US-2 | S-2-2 | 待執行 | 待執行 | 待執行 | 待執行 |
| US-2 | S-2-3 | 待執行 | 待執行 | 待執行 | 待執行 |
| US-2 | S-2-4 | 待執行 | 待執行 | 待執行 | 待執行 |
| US-2 | S-2-5 | 待執行 | 待執行 | 待執行 | 待執行 |
| US-2 | S-2-6 | 待執行 | 待執行 | 待執行 | 待執行 |
| US-3 | S-3-1 | 待執行 | 待執行 | 待執行 | 待執行 |
| US-3 | S-3-2 | 待執行 | 待執行 | 待執行 | 待執行 |

| User Story | 完成閘門 |
| --- | --- |
| US-1 | 待執行 |
| US-2 | 待執行 |
| US-3 | 待執行 |

---

## 5. 假設

- 前端套件為 Playwright；Scenario 層使用 api-plan Mock，整合層停用 Mock
- server-rendered 頁面為受測對象；靜態雛形僅供 Review，不作測試入口
- 視覺延續既有後台 CSS／導覽，不另開 SPA
