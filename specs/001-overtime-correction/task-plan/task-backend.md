# 實作計畫（後端）：加班資料與計薪方式更正功能

流程版本: 2
功能分支: `001-overtime-correction`
建立日期: 2026-08-25
狀態: 完成

---

## 1. 規格閱讀

- [x] 讀取 `spec.md`、`e2e-test-plan.md`、`plan.md`、`system-analyze/technical-research.md`、`DDL.md`、`api-plan.md`

```bash
ls specs/001-overtime-correction specs/001-overtime-correction/system-analyze
```

---

## 2. 環境建立

### 2.1 執行環境
- [x] `docker compose up --build -d` 啟動 `legacy-web`＋MySQL
- [x] 確認 `http://localhost:8088` 可開啟既有後台

### 2.2 Schema／資料
- [x] 準備可重跑 v1→v2 升級與基準版本回填（時薪／計薪規則 `effective_from=2000-01-01`）
- [x] 測試資料可重置（seed 含遠峰零售範例與 7／8 月對照資料）

### 2.3 測試／驗收基建
- [x] 重建 `tests/run.php` 後端 Scenario 入口，能依 User Story／Scenario 篩選並輸出契約證據 JSON
- [x] 測試入口為正式 HTTP／Controller 行為（可重置 DB），不是直接查表當唯一斷言
- [x] 最小 smoke：`docker compose exec -T legacy-web php tests/run.php --smoke`
- [x] 本節不可實作更正 preview／confirm 業務行為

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
    - 前置：測試資料庫已重置並載入遠峰零售 A02301／2026-08-08 加班
    - 打：正式 API 送出範例更正預覽
    - 看：預覽 API 回應與再次讀取更正表單現值 API
    - 期望：回傳本筆 before／after，且正式加班尚未永久變更
    - 還沒做時：預覽端點不存在或回 404，主斷言失敗
  - 契約案例：API-001-C1, API-001-C2, API-002-C1, API-002-C2
- [x] `/tdd-e2e-green` — S-1-1:
  - 實作計畫：
    - 在 PayrollsController／PayrollCorrection 落地 preview：驗證輸入、建立 ephemeral draft、以統一計薪器算本筆差異；不寫正式加班／版本表
    - 本則不驗證：確認寫入、月結、前端畫面
- [x] `/tdd-e2e-refactor` — S-1-1:
  - 整理範圍：
    - 只整理本則 preview／draft 建立路徑與計薪呼叫
    - 不准擴到確認寫入、月結、前端畫面
- [x] `User Story 層內全綠閘門` — S-1-1:
  - 累積測試：`docker compose exec -T legacy-web php tests/run.php --grep US-1`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-1 --scenario S-1-1 --contract-id API-001-C1 --contract-id API-001-C2 --contract-id API-002-C1 --contract-id API-002-C2 --require-source backend-contract`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-1-2 接受三種未滿單位處理選項

- [x] `/tdd-e2e-red` — S-1-2 接受三種未滿單位處理選項:
  - 受測行為：
    - 前置：測試資料庫有一筆可更正加班
    - 打：正式 API 分別以 floor／half_up／ceil 送預覽
    - 看：預覽 API 成功回應的 after.remainder_policy
    - 期望：三種選項皆被接受並回傳預覽
    - 還沒做時：非 floor 被拒絕或未支援
  - 契約案例：API-002-C1
- [x] `/tdd-e2e-green` — S-1-2:
  - 實作計畫：
    - preview 驗證 remainder_policy 三值並納入計算
    - 本則不驗證：前端下拉 UI、確認寫入
- [x] `/tdd-e2e-refactor` — S-1-2:
  - 整理範圍：
    - 只整理本則政策驗證與對應計算分支
    - 不准擴到前端下拉 UI、確認寫入
- [x] `User Story 層內全綠閘門` — S-1-2:
  - 累積測試：`docker compose exec -T legacy-web php tests/run.php --grep US-1`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-1 --scenario S-1-2 --contract-id API-002-C1 --require-source backend-contract`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-1-3 只改加班時間仍可預覽

- [x] `/tdd-e2e-red` — S-1-3 只改加班時間仍可預覽:
  - 受測行為：
    - 前置：測試資料庫有一筆可更正加班
    - 打：正式 API 只改加班結束時間送預覽
    - 看：預覽 API 成功回應
    - 期望：允許預覽成功
    - 還沒做時：後端要求必須同時改計薪方式
  - 契約案例：API-002-C1
- [x] `/tdd-e2e-green` — S-1-3:
  - 實作計畫：
    - preview 允許部分欄位變更
    - 本則不驗證：正式確認寫入
- [x] `/tdd-e2e-refactor` — S-1-3:
  - 整理範圍：
    - 只整理本則部分更新驗證
    - 不准擴到正式確認寫入
- [x] `User Story 層內全綠閘門` — S-1-3:
  - 累積測試：`docker compose exec -T legacy-web php tests/run.php --grep US-1`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-1 --scenario S-1-3 --contract-id API-002-C1 --require-source backend-contract`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-1-4 只改計薪方式仍可預覽

- [x] `/tdd-e2e-red` — S-1-4 只改計薪方式仍可預覽:
  - 受測行為：
    - 前置：測試資料庫有一筆可更正加班
    - 打：正式 API 只改計薪單位／未滿單位／生效日送預覽
    - 看：預覽 API 成功回應
    - 期望：允許預覽成功
    - 還沒做時：後端拒絕未改時間的預覽
  - 契約案例：API-002-C1
- [x] `/tdd-e2e-green` — S-1-4:
  - 實作計畫：
    - preview 允許只改計薪方式
    - 本則不驗證：前端表單細節
- [x] `/tdd-e2e-refactor` — S-1-4:
  - 整理範圍：
    - 只整理本則部分更新驗證
    - 不准擴到前端表單細節
- [x] `User Story 層內全綠閘門` — S-1-4:
  - 累積測試：`docker compose exec -T legacy-web php tests/run.php --grep US-1`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-1 --scenario S-1-4 --contract-id API-002-C1 --require-source backend-contract`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

- [x] `User Story 完成閘門` — US-1:
  - User Story 測試：`docker compose exec -T legacy-web php tests/run.php --grep US-1`
  - 全層回歸：`docker compose exec -T legacy-web php tests/run.php`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-1 --require-source backend-contract`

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
    - 前置：同客戶至少兩筆加班；僅對其中一筆送預覽
    - 打：正式 API 取得該筆預覽
    - 看：預覽 API 回應本體
    - 期望：只含目前這筆 before／after，無其他加班清單
    - 還沒做時：回應夾帶其他加班摘要
  - 契約案例：API-002-C3
- [x] `/tdd-e2e-green` — S-2-1:
  - 實作計畫：
    - preview 回應結構鎖定單筆
    - 本則不驗證：確認後其他筆重算
- [x] `/tdd-e2e-refactor` — S-2-1:
  - 整理範圍：
    - 只整理本則回應組裝
    - 不准擴到確認後其他筆重算
- [x] `User Story 層內全綠閘門` — S-2-1:
  - 累積測試：`docker compose exec -T legacy-web php tests/run.php --grep US-2`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-2 --scenario S-2-1 --contract-id API-002-C3 --require-source backend-contract`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-2-2 確認後永久生效

- [x] `/tdd-e2e-red` — S-2-2 確認後永久生效:
  - 受測行為：
    - 前置：已成功建立 draft token 的預覽
    - 打：正式 API 以 token 確認
    - 看：確認 API 回應、再次 GET correction、重用 token
    - 期望：加班與計薪設定永久生效；原 token 不可再用
    - 還沒做時：確認未寫入版本／加班或 draft 仍可確認
  - 契約案例：API-001-C3, API-003-C1, API-003-C2, API-003-C3
- [x] `/tdd-e2e-green` — S-2-2:
  - 實作計畫：
    - 交易內更新加班、upsert 時薪／計薪版本、寫 overtime_corrections、刪 draft；衝突回 409
    - 本則不驗證：月結畫面
- [x] `/tdd-e2e-refactor` — S-2-2:
  - 整理範圍：
    - 只整理本則 confirm 交易與快照比對
    - 不准擴到月結畫面
- [x] `User Story 層內全綠閘門` — S-2-2:
  - 累積測試：`docker compose exec -T legacy-web php tests/run.php --grep US-2`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-2 --scenario S-2-2 --contract-id API-001-C3 --contract-id API-003-C1 --contract-id API-003-C2 --contract-id API-003-C3 --require-source backend-contract`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-2-3 中止後不永久保存

- [x] `/tdd-e2e-red` — S-2-3 中止後不永久保存:
  - 受測行為：
    - 前置：已成功建立 draft token 的預覽
    - 打：正式 API 中止更正
    - 看：中止 API 回應與再次 GET correction
    - 期望：不永久保存；加班維持預覽前
    - 還沒做時：中止後仍可確認或加班已被改寫
  - 契約案例：API-001-C3, API-004-C1, API-004-C2
- [x] `/tdd-e2e-green` — S-2-3:
  - 實作計畫：
    - cancel 實體刪除 draft，不寫版本／稽核／加班
    - 本則不驗證：前端按鈕文案
- [x] `/tdd-e2e-refactor` — S-2-3:
  - 整理範圍：
    - 只整理本則 cancel 刪除路徑
    - 不准擴到前端按鈕文案
- [x] `User Story 層內全綠閘門` — S-2-3:
  - 累積測試：`docker compose exec -T legacy-web php tests/run.php --grep US-2`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-2 --scenario S-2-3 --contract-id API-001-C3 --contract-id API-004-C1 --contract-id API-004-C2 --require-source backend-contract`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-2-4 未確認離開後資料未生效

- [x] `/tdd-e2e-red` — S-2-4 未確認離開後資料未生效:
  - 受測行為：
    - 前置：已預覽產生 draft，但未呼叫 confirm
    - 打：正式 API 再次讀取更正表單現值
    - 看：GET correction 回應
    - 期望：正式加班維持預覽前內容
    - 還沒做時：預覽當下已永久寫入
  - 契約案例：API-001-C3
- [x] `/tdd-e2e-green` — S-2-4:
  - 實作計畫：
    - 確保 preview 僅寫 draft
    - 本則不驗證：瀏覽器關閉行為本身
- [x] `/tdd-e2e-refactor` — S-2-4:
  - 整理範圍：
    - 只整理本則讀取斷言相關路徑
    - 不准擴到瀏覽器關閉行為本身
- [x] `User Story 層內全綠閘門` — S-2-4:
  - 累積測試：`docker compose exec -T legacy-web php tests/run.php --grep US-2`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-2 --scenario S-2-4 --contract-id API-001-C3 --require-source backend-contract`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-2-5 生效日前的加班結果維持不變

- [x] `/tdd-e2e-red` — S-2-5 生效日前的加班結果維持不變:
  - 受測行為：
    - 前置：同客戶有 7 月與 8 月加班；8 月流程已確認生效日 2026-08-01 新規
    - 打：正式 API 讀取 7 月加班計薪結果
    - 看：GET correction（7 月筆）
    - 期望：7 月結果與更正前相同
    - 還沒做時：7 月被新規重算改變
  - 契約案例：API-001-C3, API-003-C1
- [x] `/tdd-e2e-green` — S-2-5:
  - 實作計畫：
    - 計薪依 work_date 選版本；確認寫入不影響生效日前
    - 本則不驗證：預覽頁是否列出 7 月
- [x] `/tdd-e2e-refactor` — S-2-5:
  - 整理範圍：
    - 只整理本則生效日查詢與歷史保護
    - 不准擴到預覽頁是否列出 7 月
- [x] `User Story 層內全綠閘門` — S-2-5:
  - 累積測試：`docker compose exec -T legacy-web php tests/run.php --grep US-2`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-2 --scenario S-2-5 --contract-id API-001-C3 --contract-id API-003-C1 --require-source backend-contract`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-2-6 確認後同範圍其他加班於查詢可見新規

- [x] `/tdd-e2e-red` — S-2-6 確認後同範圍其他加班於查詢可見新規:
  - 受測行為：
    - 前置：已確認客戶計薪方式變更；另有同客戶 ≥ 生效日加班
    - 打：正式 API 讀取該其他加班
    - 看：GET correction（其他筆）
    - 期望：依新計薪方式計算
    - 還沒做時：其他加班仍用舊規則
  - 契約案例：API-001-C3
- [x] `/tdd-e2e-green` — S-2-6:
  - 實作計畫：
    - 讀取路徑共用生效日規則查詢
    - 本則不驗證：預覽清單是否列其他筆
- [x] `/tdd-e2e-refactor` — S-2-6:
  - 整理範圍：
    - 只整理本則讀取計算共用
    - 不准擴到預覽清單是否列其他筆
- [x] `User Story 層內全綠閘門` — S-2-6:
  - 累積測試：`docker compose exec -T legacy-web php tests/run.php --grep US-2`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-2 --scenario S-2-6 --contract-id API-001-C3 --require-source backend-contract`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

- [x] `User Story 完成閘門` — US-2:
  - User Story 測試：`docker compose exec -T legacy-web php tests/run.php --grep US-2`
  - 全層回歸：`docker compose exec -T legacy-web php tests/run.php`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-2 --require-source backend-contract`

---

### US-3 以既有月結報表核對更正後結果（優先級：P3）

#### AC / Edge

- AC-3-1 選擇 2026-08 即可看到更新後結果且無需重跑按鈕
- Edge-3-1 無加班月份維持可理解空結果

#### S-3-1 月結查詢反映已生效更正

- [x] `/tdd-e2e-red` — S-3-1 月結查詢反映已生效更正:
  - 受測行為：
    - 前置：範例更正已確認生效
    - 打：正式 API 查詢 2026-08 月結
    - 看：GET /reports/monthly 回應列
    - 期望：反映更新後加班／計薪；不需 regenerate
    - 還沒做時：月結仍顯示更正前結果
  - 契約案例：API-005-C1, API-005-C2
- [x] `/tdd-e2e-green` — S-3-1:
  - 實作計畫：
    - monthlyReport 改走統一計薪器與生效日規則
    - 本則不驗證：前端是否顯示重跑按鈕
- [x] `/tdd-e2e-refactor` — S-3-1:
  - 整理範圍：
    - 只整理本則月結計算路徑
    - 不准擴到前端是否顯示重跑按鈕
- [x] `User Story 層內全綠閘門` — S-3-1:
  - 累積測試：`docker compose exec -T legacy-web php tests/run.php --grep US-3`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-3 --scenario S-3-1 --contract-id API-005-C1 --contract-id API-005-C2 --require-source backend-contract`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

#### S-3-2 無加班月份回傳可理解空結果

- [x] `/tdd-e2e-red` — S-3-2 無加班月份回傳可理解空結果:
  - 受測行為：
    - 前置：目標月份無加班
    - 打：正式 API 查詢該月月結
    - 看：月結 API rows
    - 期望：空陣列可理解空結果，非 500
    - 還沒做時：空月份回 500
  - 契約案例：API-005-C1
- [x] `/tdd-e2e-green` — S-3-2:
  - 實作計畫：
    - 空月份回 200 + 空 rows
    - 本則不驗證：前端空狀態措辭微差
- [x] `/tdd-e2e-refactor` — S-3-2:
  - 整理範圍：
    - 只整理本則空結果處理
    - 不准擴到前端空狀態措辭微差
- [x] `User Story 層內全綠閘門` — S-3-2:
  - 累積測試：`docker compose exec -T legacy-web php tests/run.php --grep US-3`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-3 --scenario S-3-2 --contract-id API-005-C1 --require-source backend-contract`
  - 完成：同層、同一 User Story 到目前 Scenario 的測試與契約證據全部通過

- [x] `User Story 完成閘門` — US-3:
  - User Story 測試：`docker compose exec -T legacy-web php tests/run.php --grep US-3`
  - 全層回歸：`docker compose exec -T legacy-web php tests/run.php`
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-backend.json --user-story US-3 --require-source backend-contract`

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

- 後端測試以 Docker 內 `php tests/run.php` 為入口，並於執行期輸出契約證據 JSON
- Schema 升級與基準回填在環境章節完成，不在個別 Scenario Green 重複發明
- 不引入 ORM／Composer；計算收斂於 Model／同層純 PHP 類別
