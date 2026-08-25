# 資料計畫：加班資料與計薪方式更正功能

**功能分支**: `001-overtime-correction`
**建立日期**: 2026-08-25
**狀態**: 草稿

## 實體：OvertimeRecord（加班資料）

單筆加班紀錄。更正流程可調整加班起迄與休息扣除；計薪結果不落庫，依工作日套用當時生效的時薪與客戶計薪規則即時計算。

| 欄位 | 型別 | 必填 | 說明 | 驗證規則 | 對應 User Story |
| --- | --- | --- | --- | --- | --- |
| `id` | INTEGER | 系統產生 | 加班主鍵 | 主鍵，全域唯一 | — |
| `employee_id` | INTEGER | 是 | 所屬員工 | 對應 `Employee.id`（關聯見「實體關聯設計」） | US1 |
| `work_date` | DATE | 是 | 工作日 | 有效日期；生效日分界以此判定 (US1-FR1, GR-002) | US1, US2, US3 |
| `started_at` | DATETIME | 是 | 加班開始 | 必填 (US1-FR1) | US1, US2 |
| `ended_at` | DATETIME | 是 | 加班結束 | 必填；須晚於 `started_at` (US1-FR1) | US1, US2 |
| `break_minutes` | INTEGER | 是 | 休息扣除（分鐘） | ≥ 0；不得大於加班區間分鐘 (US1-FR1) | US1, US2 |
| `status` | TEXT | 是 | 既有狀態列舉 | 限 `pending`／`confirmed`／`calculated` | — |
| `note` | TEXT | 是 | 既有備註 | 可空字串 | — |
| `updated_at` | DATETIME | 系統產生 | 最後更新時間；預覽確認併發比對用 | 寫入／確認時更新 | US2 |

### 衍生屬性

- **`raw_minutes`（原始加班分鐘）**：由 `started_at`、`ended_at`、`break_minutes` 計算，負值歸零；不落庫。
- **`payable_minutes`（計薪分鐘）**：依工作日命中的客戶計薪規則取單位與 `remainder_policy` 後計算；不落庫 (US1, US2, US3)。
- **`overtime_pay`（加班費）**：依 `payable_minutes` 與工作日命中的員工時薪、既有倍率計算；不落庫 (US1, US2, US3)。

### 範例資料輸出

```json
{
  "id": 1001,
  "employee_id": 2301,
  "work_date": "2026-08-08",
  "started_at": "2026-08-08 18:00:00",
  "ended_at": "2026-08-08 19:50:00",
  "break_minutes": 0,
  "status": "calculated",
  "note": "",
  "updated_at": "2026-08-25 10:00:00"
}
```

---

## 實體：Employee（員工）

既有員工主檔。本期不改員工基本資料結構；時薪真相改由版本表承載，`hourly_rate` 過渡期可保留作相容。

| 欄位 | 型別 | 必填 | 說明 | 驗證規則 | 對應 User Story |
| --- | --- | --- | --- | --- | --- |
| `id` | INTEGER | 系統產生 | 員工主鍵 | 主鍵 | — |
| `company_id` | INTEGER | 是 | 所屬客戶 | 對應 `Company.id` | US1 |
| `employee_no` | TEXT | 是 | 員工編號 | 非空白；客戶內可辨識 | US1 |
| `name` | TEXT | 是 | 姓名 | 非空白 | US1 |
| `hourly_rate` | INTEGER | 是 | 過渡期相容用現況時薪 | ≥ 0；查詢真相以版本表為準 (US1-FR2, GR-001) | US1 |

### 衍生屬性

無

### 範例資料輸出

```json
{
  "id": 2301,
  "company_id": 23,
  "employee_no": "A02301",
  "name": "陳家豪",
  "hourly_rate": 240
}
```

---

## 實體：Company（客戶）

既有客戶主檔。計薪單位與未滿單位處理改由版本表承載，不另建完整客戶設定模組。

| 欄位 | 型別 | 必填 | 說明 | 驗證規則 | 對應 User Story |
| --- | --- | --- | --- | --- | --- |
| `id` | INTEGER | 系統產生 | 客戶主鍵 | 主鍵 | — |
| `name` | TEXT | 是 | 客戶名稱 | 非空白 | US1 |
| `payroll_code` | TEXT | 是 | 客戶計薪代碼 | 非空白；全域唯一 | — |
| `note` | TEXT | 是 | 備註 | 可空字串 | — |

### 衍生屬性

無

### 範例資料輸出

```json
{
  "id": 23,
  "name": "遠峰零售",
  "payroll_code": "C023",
  "note": ""
}
```

---

## 實體：EmployeeHourlyRateVersion（員工時薪版本）

特定員工自某生效日起適用的時薪。同一員工同一生效日僅一列；確認更正時可新增或覆寫同日版本。

| 欄位 | 型別 | 必填 | 說明 | 驗證規則 | 對應 User Story |
| --- | --- | --- | --- | --- | --- |
| `id` | INTEGER | 系統產生 | 版本主鍵 | 主鍵 | — |
| `employee_id` | INTEGER | 是 | 所屬員工 | 對應 `Employee.id` (US1-FR2, GR-001) | US1, US2 |
| `effective_from` | DATE | 是 | 生效日 | 有效日期；與 `employee_id` 組成唯一鍵 (US1-FR1, GR-002) | US1, US2, US3 |
| `hourly_rate` | INTEGER | 是 | 每小時薪資（元） | ≥ 0 (US1-FR2) | US1, US2 |

複合唯一：`(employee_id, effective_from)`。

### 衍生屬性

無

### 範例資料輸出

```json
{
  "id": 501,
  "employee_id": 2301,
  "effective_from": "2026-08-01",
  "hourly_rate": 260
}
```

---

## 實體：CompanyPayrollRuleVersion（客戶計薪方式版本）

特定客戶自某生效日起適用的計薪單位與未滿單位處理。同一客戶同一生效日僅一列。

| 欄位 | 型別 | 必填 | 說明 | 驗證規則 | 對應 User Story |
| --- | --- | --- | --- | --- | --- |
| `id` | INTEGER | 系統產生 | 版本主鍵 | 主鍵 | — |
| `company_id` | INTEGER | 是 | 所屬客戶 | 對應 `Company.id` (US1-FR3, GR-001) | US1, US2 |
| `effective_from` | DATE | 是 | 生效日 | 有效日期；與 `company_id` 組成唯一鍵 (US1-FR1, GR-002) | US1, US2, US3 |
| `billing_unit_minutes` | INTEGER | 是 | 計薪單位（分鐘） | > 0 (US1-FR3) | US1, US2 |
| `remainder_policy` | TEXT | 是 | 未滿單位處理 | 限 `floor`／`half_up`／`ceil` (US1-FR3) | US1, US2 |

複合唯一：`(company_id, effective_from)`。

### 衍生屬性

無

### 範例資料輸出

```json
{
  "id": 301,
  "company_id": 23,
  "effective_from": "2026-08-01",
  "billing_unit_minutes": 15,
  "remainder_policy": "floor"
}
```

---

## 實體：OvertimeCorrection（加班更正稽核）

正式確認後永久保存的更正紀錄，含更正原因與前後快照。僅確認成功才寫入；不承載 ephemeral 預覽狀態。

| 欄位 | 型別 | 必填 | 說明 | 驗證規則 | 對應 User Story |
| --- | --- | --- | --- | --- | --- |
| `id` | INTEGER | 系統產生 | 稽核主鍵 | 主鍵 | — |
| `overtime_record_id` | INTEGER | 是 | 被更正的加班 | 對應 `OvertimeRecord.id` (US2-FR3) | US2 |
| `reason` | TEXT | 是 | 更正原因 | 非空白 (US1-FR1) | US1, US2 |
| `effective_from` | DATE | 是 | 本次計薪／時薪生效日 | 有效日期 (US1-FR1, GR-002) | US1, US2 |
| `before_snapshot` | TEXT | 是 | 確認前快照（JSON 字串） | 非空白 JSON | US2 |
| `after_snapshot` | TEXT | 是 | 確認後快照（JSON 字串） | 非空白 JSON | US2 |
| `confirmed_at` | DATETIME | 系統產生 | 正式確認時間 | 寫入時產生 (US2-FR3) | US2 |

### 衍生屬性

無

### 範例資料輸出

```json
{
  "id": 9001,
  "overtime_record_id": 1001,
  "reason": "客戶補登正確下班時間並調整 8 月計薪資料",
  "effective_from": "2026-08-01",
  "before_snapshot": "{\"ended_at\":\"2026-08-08 19:25:00\",\"hourly_rate\":240,\"billing_unit_minutes\":30,\"remainder_policy\":\"half_up\"}",
  "after_snapshot": "{\"ended_at\":\"2026-08-08 19:50:00\",\"hourly_rate\":260,\"billing_unit_minutes\":15,\"remainder_policy\":\"floor\"}",
  "confirmed_at": "2026-08-25 10:05:00"
}
```

---

## 實體：OvertimeCorrectionDraft（加班更正草稿）

預覽階段的 ephemeral 暫存：含輸入、原資料快照與一次性 token。中止、逾時或 token 失效時實體刪除；確認成功後刪除 draft 並另寫 `OvertimeCorrection`。

| 欄位 | 型別 | 必填 | 說明 | 驗證規則 | 對應 User Story |
| --- | --- | --- | --- | --- | --- |
| `id` | INTEGER | 系統產生 | 草稿主鍵 | 主鍵 | — |
| `token` | TEXT | 系統產生 | 一次性確認 token | 全域唯一；確認／中止後刪除列 (US2-FR3, US2-FR4) | US2 |
| `overtime_record_id` | INTEGER | 是 | 目標加班 | 對應 `OvertimeRecord.id` (US2-FR2) | US2 |
| `payload` | TEXT | 是 | 使用者輸入與預覽計算所需 JSON | 非空白 JSON (US1-FR1, US2-FR1) | US1, US2 |
| `source_snapshot` | TEXT | 是 | 預覽當下原資料快照 JSON | 非空白；確認時比對併發 (US2-FR3) | US2 |
| `expires_at` | DATETIME | 是 | 過期時間 | 必填；逾期實體刪除 (US2-FR4) | US2 |
| `created_at` | DATETIME | 系統產生 | 建立時間 | 寫入時產生 | US2 |

### 衍生屬性

無

### 範例資料輸出

```json
{
  "id": 7001,
  "token": "drf_01JABCDEEXAMPLETOKEN",
  "overtime_record_id": 1001,
  "payload": "{\"ended_at\":\"19:50\",\"hourly_rate\":260,\"billing_unit_minutes\":15,\"remainder_policy\":\"floor\",\"effective_from\":\"2026-08-01\",\"reason\":\"客戶補登正確下班時間並調整 8 月計薪資料\"}",
  "source_snapshot": "{\"updated_at\":\"2026-08-25 09:00:00\",\"ended_at\":\"2026-08-08 19:25:00\"}",
  "expires_at": "2026-08-25 11:00:00",
  "created_at": "2026-08-25 10:00:00"
}
```

---

## 約束清單

> 僅列實體內部欄位／屬性約束。實體之間的關聯形狀與理由見下方「實體關聯設計」。

- 因為修改頁必須能調整加班起迄與休息（US1-FR1），所以 `overtime_records.started_at`／`ended_at`／`break_minutes` 必填，且結束須晚於開始、休息分鐘 ≥ 0。
- 因為併發下確認前原資料可能被改（US2-FR3），所以 `overtime_records.updated_at` 必填並於寫入時更新，供確認比對。
- 因為計薪結果必須與明細／月結一致且可依生效日重算（US2, US3, GR-002），所以 `raw_minutes`／`payable_minutes`／`overtime_pay` 不落庫，改查詢時計算。
- 因為員工時薪只套用該員工且需生效日分界（US1-FR2, GR-001, GR-002），所以 `employee_hourly_rate_versions` 以 `(employee_id, effective_from)` 唯一，且 `hourly_rate` ≥ 0。
- 因為客戶計薪單位與未滿單位處理需三種選項並生效日分界（US1-FR3, GR-002），所以 `remainder_policy` 限 `floor`／`half_up`／`ceil`，且 `(company_id, effective_from)` 唯一、`billing_unit_minutes` > 0。
- 因為更正原因為必填欄位（US1-FR1），所以 `overtime_corrections.reason` 必填且非空白。
- 因為只有正式確認才永久生效（US2-FR3），所以永久稽核表不存 draft／cancelled 狀態列。
- 因為中止不得永久保存本次變更（US2-FR4），所以 draft 以獨立表暫存，中止／逾時實體刪除，不改寫為作廢列。
- 因為預覽只針對目前這筆加班（US2-FR2），所以 draft／稽核皆以單一 `overtime_record_id` 錨定，不存其他加班清單。

---

## 實體關聯設計

```mermaid
classDiagram
    direction LR
    class Company {
        id
        name
        payroll_code
    }
    class Employee {
        id
        company_id
        employee_no
        hourly_rate
    }
    class OvertimeRecord {
        id
        employee_id
        work_date
        started_at
        ended_at
        break_minutes
        updated_at
    }
    class EmployeeHourlyRateVersion {
        id
        employee_id
        effective_from
        hourly_rate
    }
    class CompanyPayrollRuleVersion {
        id
        company_id
        effective_from
        billing_unit_minutes
        remainder_policy
    }
    class OvertimeCorrection {
        id
        overtime_record_id
        reason
        effective_from
        before_snapshot
        after_snapshot
        confirmed_at
    }
    class OvertimeCorrectionDraft {
        id
        token
        overtime_record_id
        payload
        source_snapshot
        expires_at
    }
    Company "1" --> "0..*" Employee : employs
    Employee ..> Company : company_id
    Employee "1" --> "0..*" OvertimeRecord : has
    OvertimeRecord ..> Employee : employee_id
    Employee "1" --> "0..*" EmployeeHourlyRateVersion : rate_versions
    EmployeeHourlyRateVersion ..> Employee : employee_id
    Company "1" --> "0..*" CompanyPayrollRuleVersion : rule_versions
    CompanyPayrollRuleVersion ..> Company : company_id
    OvertimeRecord "1" --> "0..*" OvertimeCorrection : audits
    OvertimeCorrection ..> OvertimeRecord : overtime_record_id
    OvertimeRecord "1" --> "0..*" OvertimeCorrectionDraft : drafts
    OvertimeCorrectionDraft ..> OvertimeRecord : overtime_record_id
```

### 設計脈絡

- 因為員工隸屬單一客戶、加班隸屬單一員工（既有模型），所以 `Company`—`Employee`—`OvertimeRecord` 維持 `1`—`0..*` 鏈，不改基數。
- 因為員工時薪只套用該員工且需多個生效日版本（GR-001, GR-002），所以 `Employee` 與 `EmployeeHourlyRateVersion` 採 `1`—`0..*`，不以覆寫 `Employee.hourly_rate` 取代歷史。
- 因為客戶計薪方式套用該客戶全體且需生效日版本（GR-001, GR-002），所以 `Company` 與 `CompanyPayrollRuleVersion` 採 `1`—`0..*`，不另建完整設定模組實體網。
- 因為確認後稽核永久保留、預覽 draft 可刪（US2-FR3, US2-FR4），所以 `OvertimeCorrection` 與 `OvertimeCorrectionDraft` 分表；draft 刪除不級聯刪加班本體。
- 因為預覽／稽核只錨定目前這筆加班（US2-FR2），所以兩者皆以 `overtime_record_id` 指向單一 `OvertimeRecord`，不建立對其他加班的關聯邊。
- 因為刪除客戶／員工非本期範圍，所以版本表與加班對外鍵不採 CASCADE 刪主檔；draft 隨流程刪除即可。

## 假設

- 關鍵實體「員工時薪」「客戶計薪方式」落為版本表；「更正原因」落在 `OvertimeCorrection.reason`；「更正預覽」落為 ephemeral `OvertimeCorrectionDraft`，不獨立永久實體
- 升級時為每位員工／客戶回填基準版本 `effective_from = 2000-01-01`，內容對齊現行時薪與硬編碼規則
- 同一主體同一 `effective_from` 再次確認時更新該版本列；前後完整值由 `OvertimeCorrection` 快照保留
- 適用規則查詢：`effective_from <= work_date ORDER BY effective_from DESC LIMIT 1`
- `employees.hourly_rate` 過渡期保留；讀取計薪以版本表為準
- Draft TTL 與逾時清除觸發（請求時清理或確認前檢查）由實作決定，但逾期必須可實體刪除
- 加班費倍率維持既有計算，不落庫為可設定欄位
