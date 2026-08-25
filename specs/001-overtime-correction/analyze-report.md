# 規格分析報告：加班資料與計薪方式更正功能

**功能分支**: `001-overtime-correction`
**建立日期**: 2026-08-25
**狀態**: 草稿

---

## 每階段產物盤點表

| 產物 | 路徑 | 狀態 |
| --- | --- | --- |
| 功能規格 | `specs/001-overtime-correction/spec.md` | 存在 |
| 系統分析總覽 | `specs/001-overtime-correction/plan.md` | 存在 |
| 技術研究 | `specs/001-overtime-correction/system-analyze/technical-research.md` | 存在 |
| 資料計畫 | `specs/001-overtime-correction/system-analyze/data-plan.md` | 存在 |
| DDL | `specs/001-overtime-correction/system-analyze/DDL.md` | 存在 |
| API 計畫 | `specs/001-overtime-correction/system-analyze/api-plan.md` | 存在 |
| API 契約案例 | `specs/001-overtime-correction/system-analyze/api-plan.md#可機械驗證契約` | 存在 |
| UI 計畫 | `specs/001-overtime-correction/system-analyze/ui-plan.md` | 存在 |
| 端對端測試計畫 | `specs/001-overtime-correction/e2e-test-plan.md` | 存在 |
| 後端實作計畫 | `specs/001-overtime-correction/task-plan/task-backend.md` | 存在 |
| 前端實作計畫 | `specs/001-overtime-correction/task-plan/task-frontend.md` | 存在 |
| 整合實作計畫 | `specs/001-overtime-correction/task-plan/task-integration.md` | 存在 |

> 狀態用語：`存在`／`缺失`／`不適用`（plan 未要求且合理跳過）。

---

## 問題總表

| 編號 | 比對依據 | 嚴重程度 | 位置 | 摘要 | 建議處理 |
| --- | --- | --- | --- | --- | --- |
| 一致-1 | 跨層一致性 | （已解消） | `plan.md`／`technical-research.md`／`api-plan.md` ↔ e2e／task-frontend | 原衝突：plan／research 禁 Mock，e2e／task 要求 Mock。**已拍板**：前端 Scenario 使用 API Mock；整合才停用 Mock。上游 plan／research／api-plan 假設已改寫對齊。 | 無需再重跑 e2e／task；實作依此策略即可 |
| 覆蓋-1 | 覆蓋 | 中 | `spec.md`（GR-003） | 「不新增帳號／角色／權限」無獨立 Scenario、API／UI 追溯欄；僅規格假設與全域約束。基線功能不依賴此 ID 的正向路徑，但實作審查無機械閘門。 | 可在 e2e blocked／假設補一句「沿用現有登入、不新增權限點」；或接受以 Review checklist 人工確認，不必另開薄切片 |
| 覆蓋-2 | 覆蓋 | 中 | `e2e-test-plan.md`（Edge-G-3／GR-004） | 「不可調整加班費倍率」刻意不開薄切片；e2e 說明依 UI 不提供欄位＋實作審查。與 GR-004 對齊但無 Scenario／Task ID。 | 實作時依 ui-plan 確認無倍率欄；若需機械覆蓋，再補負向 Scenario 並重跑 `/e2e-test-plan`、`/task-plan` |
| 一致-2 | 跨層一致性 | 低 | `e2e-test-plan.md`（Edge-2-1） | Edge-2-1（修改前後某欄相同仍可預覽）未獨立 Scenario；文件已聲明由 S-1-3／S-1-4 間接覆蓋。 | 可接受；若驗收要顯式斷言「同值欄位仍顯示」，再補薄切片 |

> 機械契約引用檢查：`validate_api_contract_references.py --package specs/001-overtime-correction` → **OK**（13 則契約之 `required_evidence` 在 e2e／三層 task 皆有對應落點）。

---

## 規格覆蓋矩陣

| 需求編號 | 摘要 | 介面落點 | Scenario | Task | 備註 |
| --- | --- | --- | --- | --- | --- |
| US1-FR1 | 修改頁可調加班與計薪欄位（含更正原因） | `GET/POST …/correction`；P-EDIT（ui-plan） | S-1-1、S-1-3（後端／前端）；整合 US-1 | task-backend、task-frontend、task-integration | — |
| US1-FR2 | 同流程調整該員工時薪 | preview／correction 契約；P-EDIT | S-1-1（後端明示；前端同 Scenario 行為） | 三層 US-1 | 前端 e2e FR 欄未逐條列 US1-FR2，行為仍覆蓋 |
| US1-FR3 | 未滿單位三種處理＋客戶計薪單位／生效日 | preview 契約；P-EDIT | S-1-1、S-1-2、S-1-4 | 三層 US-1 | — |
| US1-FR4 | 同流程處理本筆加班與時薪／計薪方式 | preview；P-EDIT | S-1-1 | 三層 US-1 | 不另建客戶設定模組 |
| US2-FR1 | 正式確認前提供本筆前後差異預覽 | preview；P-PREVIEW | S-2-1；整合 US-2 | 三層 US-2 | — |
| US2-FR2 | 預覽只針對目前這筆 | preview（API-002-C3）；P-PREVIEW | S-2-1 | 三層 US-2 | — |
| US2-FR3 | 確認後才永久生效 | confirm；P-PREVIEW | S-2-2、S-2-4；整合 US-2 | 三層 US-2 | — |
| US2-FR4 | 確認前可返回／中止且不永久保存 | cancel；P-PREVIEW | S-2-3、S-2-4 | 三層 US-2 | — |
| US3-FR1 | 既有月結查詢反映已生效更正 | `GET /reports/monthly`；P-MONTHLY | S-3-1、S-3-2；整合 US-3 | 三層 US-3 | — |
| US3-FR2 | 不新增獨立重跑月結按鈕 | 月結沿用既有查詢；ui-plan | S-3-1 | 三層 US-3 | — |
| GR-001 | 時薪只套員工；計薪方式套客戶 | data-plan 版本表；confirm 契約／api 追溯 | S-2-2、S-2-6（行為） | task-backend／integration | — |
| GR-002 | 同一生效日分界；生效日前不變 | 版本 `effective_from`；Edge-G-1／G-2 | S-2-5、S-2-6 | task-backend／frontend／integration | — |
| GR-003 | 不新增帳號／角色／權限 | （無獨立介面 ID） | （無） | （無專項） | 見覆蓋-1 |
| GR-004 | 不調整加班費倍率 | UI 不提供欄位（Edge-G-3 說明） | （無獨立薄切片） | （無專項） | 見覆蓋-2 |

---

## 驗收覆蓋矩陣

| AC／Edge | 摘要 | Scenario | 後端 | 前端 | 整合 | Task 落點 | 備註 |
| --- | --- | --- | --- | --- | --- | --- | --- |
| AC-1-1 | 遠峰範例完成欄位調整並進預覽 | S-1-1 | ✓ | ✓ | ✓（US-1） | 三層 | 整合以 US 路徑驗收，非逐 AC 薄切片 |
| AC-1-2 | 三種未滿單位處理可作為輸入 | S-1-2 | ✓ | ✓ | ✓（US-1） | 三層 | — |
| Edge-1-1 | 只改加班時間仍可預覽 | S-1-3 | ✓ | ✓ | ✓（US-1） | 三層 | — |
| Edge-1-2 | 只改計薪方式仍可預覽 | S-1-4 | ✓ | ✓ | ✓（US-1） | 三層 | — |
| AC-2-1 | 預覽只含本筆差異 | S-2-1 | ✓ | ✓ | ✓（US-2） | 三層 | — |
| AC-2-2 | 確認後永久生效 | S-2-2 | ✓ | ✓ | ✓（US-2） | 三層 | — |
| AC-2-3 | 中止後不永久保存 | S-2-3 | ✓ | ✓ | ✓（US-2） | 三層 | — |
| Edge-2-1 | 前後同值欄位仍可預覽 | （無獨立） | — | — | — | — | 見一致-2；由 S-1-3／S-1-4 間接覆蓋 |
| Edge-2-2 | 未確認離開不生效 | S-2-4 | ✓ | ✓ | ✓（US-2） | 三層 | — |
| Edge-G-1 | 生效日前結果不變 | S-2-5 | ✓ | ✓ | ✓（US-2） | 三層 | — |
| Edge-G-2 | 確認後同範圍其他加班依新規 | S-2-6 | ✓ | ✓ | ✓（US-2） | 三層 | — |
| Edge-G-3 | 不可調加班費倍率 | （無薄切片） | — | — | — | — | 見覆蓋-2 |
| AC-3-1 | 月結查詢反映更新結果 | S-3-1 | ✓ | ✓ | ✓（US-3） | 三層 | — |
| Edge-3-1 | 無加班月份可理解空結果 | S-3-2 | ✓ | ✓ | ✓（US-3） | 三層 | — |

---

## 指標

| 指標 | 數值 |
| --- | --- |
| 需求總數（FR／GR 計入覆蓋者） | 14 |
| 有介面落點的需求數 | 12 |
| 有 Scenario 的需求數 | 12 |
| AC／Edge 總數 | 14 |
| 有 Scenario 的 AC／Edge 數 | 12 |
| API 契約案例總數 | 13 |
| 已落到必要證據來源的契約案例數 | 13 |
| 發現總數 | 3（另有 1 項已解消） |
| 嚴重 | 0（一致-1 已解消） |
| 高 | 0 |
| 中 | 2 |
| 低 | 1 |

---

## 其餘發現摘要

- 後端／前端各 12 則 `S-n-m` 與 task 對層集合一致；整合 3 則 `US-n` 與 task-integration 一致。
- 錯誤契約（如 API-001-C2、API-002-C2、API-003-C2／C3、API-004-C2、API-005-C2）已掛在後端對應 Scenario 的契約案例列，滿足 `backend-contract` 證據要求；前端薄切片未強制覆蓋錯誤碼（與 api-plan「不以 frontend-mock 為必要」一致）。
- US 成功標準（`US*-SC*`）屬體驗指標，未要求落到 e2e／介面 ID，本輪不計覆蓋缺口。
- 無專案根 `constitution.md`，憲法對齊軸略過。

---

## 下一步建議

嚴重項一致-1 已依拍板「前端 Scenario 使用 Mock、整合才停用」對齊上游。無未解消嚴重項。請 Review `analyze-report.md` 剩餘中／低項後執行 `/implement`。中／低項可於實作 Review 時處理。

---

## 假設

- inventory 未另存檔；矩陣落點來自各產物既有 ID、e2e 對應欄位與 api 契約／追溯表。
- 整合欄「✓（US-n）」表示該 AC／Edge 所屬故事由整合 User Story 路徑覆蓋，而非每則 AC 另開整合薄切片（與 e2e 測試摘要總表設計一致）。
- 「有介面落點」對 GR-003／GR-004 採嚴格計分：無獨立 API／UI／資料約束 ID 則不計入有落點。
- 今日日期依執行環境為 2026-08-25。
