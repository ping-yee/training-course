# 實作計畫（整合）：加班資料與計薪方式更正功能

流程版本: 2
功能分支: `001-overtime-correction`
建立日期: 2026-08-25
狀態: 完成
範圍: 停用 Mock 的完全端對端 User Story 驗收

---

## 1. 規格閱讀

- [x] 讀取 `e2e-test-plan.md` 整合區塊、`plan.md`、`api-plan.md`、`ui-plan.md`

```bash
ls specs/001-overtime-correction/e2e-test-plan.md specs/001-overtime-correction/task-plan
```

---

## 2. 環境建立

- [x] Docker Compose 真串接可跑（Web＋MySQL）
- [x] Playwright system 測試設定為停用 API Mock、連 `http://localhost:8088`
- [x] 可重置測試資料命令可用
- [x] 本節不重搭前後端專案，不偷做故事功能

---

## 3. User Story 實作計劃

### US-1 在現有後台更正加班資料與計薪方式（優先級：P1）

#### AC / Edge

- AC-1-1
- AC-1-2
- Edge-1-1
- Edge-1-2

#### US-1 由明細進入更正並完成範例預覽輸入

- [x] `User Story 完全端對端驗收` — US-1:
  - 前置閘門：後端與前端的 US-1 完成閘門皆已通過
  - Mock：停用
  - 前端：真實執行期頁面
  - API：正式 API
  - 後端：真實後端
  - 資料：`docker compose exec -T legacy-web php tests/reset_and_seed.php`
  - 執行：`npx playwright test e2e/tests/system --grep US-1`
  - 觀測：真實瀏覽器預覽頁、正式 API 網路請求，以及再次開啟明細所見資料
  - 期望：預覽頁顯示本筆前後差異且正式加班資料尚未被永久變更
  - 契約案例：API-001-C1, API-002-C1
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-integration.json --user-story US-1 --require-source integration`
  - 失敗路由：行為缺口回到對應層 Scenario；契約不一致依 api-plan.md 判定漂移方；接線或環境缺口留在整合驗收修復

---

### US-2 預覽本筆差異後再正式確認變更（優先級：P2）

#### AC / Edge

- AC-2-1
- AC-2-2
- AC-2-3
- Edge-2-2
- Edge-G-1
- Edge-G-2

#### US-2 預覽後確認生效且中止路徑不保存

- [x] `User Story 完全端對端驗收` — US-2:
  - 前置閘門：後端與前端的 US-2 完成閘門皆已通過
  - Mock：停用
  - 前端：真實執行期頁面
  - API：正式 API
  - 後端：真實後端
  - 資料：`docker compose exec -T legacy-web php tests/reset_and_seed.php`
  - 執行：`npx playwright test e2e/tests/system --grep US-2`
  - 觀測：真實瀏覽器明細提示與欄位、正式 API 請求
  - 期望：確認那次變更已生效可見，中止那次加班維持預覽前內容
  - 契約案例：API-002-C3, API-003-C1, API-004-C1
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-integration.json --user-story US-2 --require-source integration`
  - 失敗路由：行為缺口回到對應層 Scenario；契約不一致依 api-plan.md 判定漂移方；接線或環境缺口留在整合驗收修復

---

### US-3 以既有月結報表核對更正後結果（優先級：P3）

#### AC / Edge

- AC-3-1
- Edge-3-1

#### US-3 確認後以月結查詢核對更新結果

- [x] `User Story 完全端對端驗收` — US-3:
  - 前置閘門：後端與前端的 US-3 完成閘門皆已通過
  - Mock：停用
  - 前端：真實執行期頁面
  - API：正式 API
  - 後端：真實後端
  - 資料：`docker compose exec -T legacy-web php tests/reset_and_seed.php`
  - 執行：`npx playwright test e2e/tests/system --grep US-3`
  - 觀測：真實瀏覽器月結表、正式 API 請求
  - 期望：畫面顯示更新後結果且不需重新產生月結
  - 契約案例：API-005-C1
  - 契約證據：`uv run .agents/skills/implement/scripts/validate_api_contract_evidence.py --api-plan specs/001-overtime-correction/system-analyze/api-plan.md --evidence tests/test-results/api-contract-integration.json --user-story US-3 --require-source integration`
  - 失敗路由：行為缺口回到對應層 Scenario；契約不一致依 api-plan.md 判定漂移方；接線或環境缺口留在整合驗收修復

---

## 4. 進度總覽

| User Story | 完全端對端驗收 |
| --- | --- |
| US-1 | 待執行 |
| US-2 | 待執行 |
| US-3 | 待執行 |

---

## 5. 假設

- 整合只在後端／前端對應 US 完成閘門通過後執行
- 整合失敗不在本層擴新行為，依失敗路由回送
- 測試資料可重置，不連正式環境
