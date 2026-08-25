# API 計畫：加班資料與計薪方式更正功能

**功能分支**: `001-overtime-correction`
**建立日期**: 2026-08-25
**狀態**: 草稿
流程版本: 2

## API Schema 描述

| 欄位 | 內容 |
| --- | --- |
| 共通 Header | `Content-Type: application/json`（契約／契約測試）；server-rendered 頁面以 `application/x-www-form-urlencoded` 提交同一欄位集合。第一版不做登入 Header |
| 時間格式 | 日期 `YYYY-MM-DD`；日時 `YYYY-MM-DD HH:MM:SS`（與既有 MySQL／PHP 後台一致） |

## 共通錯誤格式

全檔共用；各 Endpoint 仍須列出會回傳的 error status，並附上對應錯誤範例。

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "ended_at must be after started_at",
    "details": []
  }
}
```

---

## 資料實體：OvertimeCorrectionSession

預覽草稿與確認寫入所使用的更正工作階段資源（對應 draft／confirm 流程）。

### 對應 User Story

| US | 描述 |
| --- | --- |
| US1 | 在現有後台更正加班資料與計薪方式 |
| US2 | 預覽本筆差異後再正式確認變更 |

### 實體形狀（欄位 + 範例資料）

> 與資料實體 DDL Mapping。

```json
{
  "token": "drf_01JABCDEEXAMPLETOKEN",
  "overtime_record_id": 1001,
  "expires_at": "2026-08-25 11:00:00",
  "before": {
    "work_date": "2026-08-08",
    "started_at": "2026-08-08 18:00:00",
    "ended_at": "2026-08-08 19:25:00",
    "break_minutes": 0,
    "hourly_rate": 240,
    "billing_unit_minutes": 30,
    "remainder_policy": "half_up",
    "raw_minutes": 85,
    "payable_minutes": 90,
    "overtime_pay": 480
  },
  "after": {
    "started_at": "2026-08-08 18:00:00",
    "ended_at": "2026-08-08 19:50:00",
    "break_minutes": 0,
    "hourly_rate": 260,
    "billing_unit_minutes": 15,
    "remainder_policy": "floor",
    "effective_from": "2026-08-01",
    "reason": "客戶補登正確下班時間並調整 8 月計薪資料",
    "raw_minutes": 110,
    "payable_minutes": 105,
    "overtime_pay": 607
  }
}
```

欄位說明（非型別定義）：

| 欄位 | 說明 |
| --- | --- |
| `token` | 一次性 draft token；確認／中止後失效並刪除 |
| `overtime_record_id` | 目前這筆加班 ID |
| `before`／`after` | 本筆修改前／後欄位與重算結果（僅本筆） |
| `effective_from` | 時薪與客戶計薪方式共用生效日 |
| `reason` | 更正原因 |

### Endpoint：`GET /payrolls/{id}/correction`

| 項目 | 內容 |
| --- | --- |
| 契約案例 | `API-001-C1`、`API-001-C2`、`API-001-C3` |
| 對應 FR | - **US1-FR1**：提供更正修改頁所需欄位現值<br>- **US1-FR2**：含該員工時薪<br>- **US1-FR3**：含客戶計薪單位／未滿單位處理／生效日 |
| 說明 | 取得單筆加班更正表單初始資料（修改頁） |
| 設計備註 | 只讀；不建立 draft；找不到加班回 404 |

#### Parameters

| 位置 | 名稱 | 必填 | 範例 |
| --- | --- | --- | --- |
| path | id | 是 | 1001 |

#### Request body

無

#### Responses

##### 200 OK — 契約案例 API-001-C1

```json
{
  "overtime_record_id": 1001,
  "employee_no": "A02301",
  "employee_name": "陳家豪",
  "company_name": "遠峰零售",
  "work_date": "2026-08-08",
  "started_at": "18:00",
  "ended_at": "19:25",
  "break_minutes": 0,
  "hourly_rate": 240,
  "billing_unit_minutes": 30,
  "remainder_policy": "half_up",
  "effective_from": "2000-01-01",
  "reason": ""
}
```

##### 404 Not Found — 契約案例 API-001-C2

```json
{
  "error": {
    "code": "NOT_FOUND",
    "message": "overtime record not found",
    "details": []
  }
}
```

##### 200 OK — 契約案例 API-001-C3

```json
{
  "overtime_record_id": 1001,
  "employee_no": "A02301",
  "employee_name": "陳家豪",
  "company_name": "遠峰零售",
  "work_date": "2026-08-08",
  "started_at": "18:00",
  "ended_at": "19:50",
  "break_minutes": 0,
  "hourly_rate": 260,
  "billing_unit_minutes": 15,
  "remainder_policy": "floor",
  "effective_from": "2026-08-01",
  "reason": "客戶補登正確下班時間並調整 8 月計薪資料"
}
```

#### 測試規劃

| 契約案例 | 情境 | 預期 Status |
| --- | --- | --- |
| API-001-C1 | 取得更正表單現值 | 200 |
| API-001-C2 | 加班不存在 | 404 |
| API-001-C3 | 確認／中止後讀取現值（US-2） | 200 |

---

### Endpoint：`POST /payrolls/{id}/correction/preview`

| 項目 | 內容 |
| --- | --- |
| 契約案例 | `API-002-C1`、`API-002-C2`、`API-002-C3` |
| 對應 FR | - **US1-FR1**：接受加班與計薪相關輸入<br>- **US1-FR3**：未滿單位三種處理<br>- **US1-FR4**：同一流程含時薪與客戶計薪方式<br>- **US2-FR1**：產生本筆前後差異預覽<br>- **US2-FR2**：預覽只針對本筆 |
| 說明 | 驗證輸入、建立 ephemeral draft、回傳本筆 before／after 差異 |
| 設計備註 | 不永久寫入加班／版本表；回傳 `token`；僅計算目前這筆 |

#### Parameters

| 位置 | 名稱 | 必填 | 範例 |
| --- | --- | --- | --- |
| path | id | 是 | 1001 |

#### Request body

```json
{
  "started_at": "18:00",
  "ended_at": "19:50",
  "break_minutes": 0,
  "hourly_rate": 260,
  "billing_unit_minutes": 15,
  "remainder_policy": "floor",
  "effective_from": "2026-08-01",
  "reason": "客戶補登正確下班時間並調整 8 月計薪資料"
}
```

#### Responses

##### 200 OK — 契約案例 API-002-C1

```json
{
  "token": "drf_01JABCDEEXAMPLETOKEN",
  "overtime_record_id": 1001,
  "expires_at": "2026-08-25 11:00:00",
  "before": {
    "ended_at": "2026-08-08 19:25:00",
    "hourly_rate": 240,
    "billing_unit_minutes": 30,
    "remainder_policy": "half_up",
    "payable_minutes": 90,
    "overtime_pay": 480
  },
  "after": {
    "ended_at": "2026-08-08 19:50:00",
    "hourly_rate": 260,
    "billing_unit_minutes": 15,
    "remainder_policy": "floor",
    "effective_from": "2026-08-01",
    "reason": "客戶補登正確下班時間並調整 8 月計薪資料",
    "payable_minutes": 105,
    "overtime_pay": 607
  }
}
```

##### 400 Bad Request — 契約案例 API-002-C2

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "ended_at must be after started_at",
    "details": []
  }
}
```

##### 200 OK — 契約案例 API-002-C3

```json
{
  "token": "drf_01JUS2ONLYTHISRECORDTOKEN",
  "overtime_record_id": 1001,
  "expires_at": "2026-08-25 11:00:00",
  "before": {
    "ended_at": "2026-08-08 19:25:00",
    "hourly_rate": 240,
    "billing_unit_minutes": 30,
    "remainder_policy": "half_up",
    "payable_minutes": 90,
    "overtime_pay": 480
  },
  "after": {
    "ended_at": "2026-08-08 19:50:00",
    "hourly_rate": 260,
    "billing_unit_minutes": 15,
    "remainder_policy": "floor",
    "effective_from": "2026-08-01",
    "reason": "客戶補登正確下班時間並調整 8 月計薪資料",
    "payable_minutes": 105,
    "overtime_pay": 607
  }
}
```

#### 測試規劃

| 契約案例 | 情境 | 預期 Status |
| --- | --- | --- |
| API-002-C1 | 預覽成功並建立 draft | 200 |
| API-002-C2 | 結束時間不合法 | 400 |
| API-002-C3 | 預覽成功（US-2 本筆差異） | 200 |

---

### Endpoint：`POST /payrolls/{id}/correction/confirm`

| 項目 | 內容 |
| --- | --- |
| 契約案例 | `API-003-C1`、`API-003-C2`、`API-003-C3` |
| 對應 FR | - **US2-FR3**：正式確認後才永久生效<br>- **GR-001**：時薪只套員工、計薪方式套客戶<br>- **GR-002**：依生效日分界寫入版本 |
| 說明 | 以 draft token 確認寫入加班欄位、版本表與永久稽核，並刪除 draft |
| 設計備註 | 交易＋原快照／`updated_at` 比對；衝突回 409；成功後 draft 實體刪除 |

#### Parameters

| 位置 | 名稱 | 必填 | 範例 |
| --- | --- | --- | --- |
| path | id | 是 | 1001 |

#### Request body

```json
{
  "token": "drf_01JABCDEEXAMPLETOKEN"
}
```

#### Responses

##### 200 OK — 契約案例 API-003-C1

```json
{
  "overtime_record_id": 1001,
  "correction_id": 9001,
  "confirmed_at": "2026-08-25 10:05:00"
}
```

##### 409 Conflict — 契約案例 API-003-C2

```json
{
  "error": {
    "code": "CONFLICT",
    "message": "source overtime record changed; preview again",
    "details": []
  }
}
```

##### 404 Not Found — 契約案例 API-003-C3

```json
{
  "error": {
    "code": "NOT_FOUND",
    "message": "draft token not found or expired",
    "details": []
  }
}
```

#### 測試規劃

| 契約案例 | 情境 | 預期 Status |
| --- | --- | --- |
| API-003-C1 | 確認成功永久生效 | 200 |
| API-003-C2 | 預覽後原資料已變 | 409 |
| API-003-C3 | token 不存在或過期 | 404 |

---

### Endpoint：`POST /payrolls/{id}/correction/cancel`

| 項目 | 內容 |
| --- | --- |
| 契約案例 | `API-004-C1`、`API-004-C2` |
| 對應 FR | - **US2-FR4**：中止本次更正且不永久保存 |
| 說明 | 依 token 實體刪除 draft，不寫入版本／稽核／加班變更 |
| 設計備註 | 幂等：token 已不存在可視為成功刪除（仍回 200）或 404；本契約採 200／404 兩案 |

#### Parameters

| 位置 | 名稱 | 必填 | 範例 |
| --- | --- | --- | --- |
| path | id | 是 | 1001 |

#### Request body

```json
{
  "token": "drf_01JABCDEEXAMPLETOKEN"
}
```

#### Responses

##### 200 OK — 契約案例 API-004-C1

```json
{
  "cancelled": true,
  "overtime_record_id": 1001
}
```

##### 404 Not Found — 契約案例 API-004-C2

```json
{
  "error": {
    "code": "NOT_FOUND",
    "message": "draft token not found or expired",
    "details": []
  }
}
```

#### 測試規劃

| 契約案例 | 情境 | 預期 Status |
| --- | --- | --- |
| API-004-C1 | 中止並刪除 draft | 200 |
| API-004-C2 | token 不存在 | 404 |

---

## 資料實體：MonthlyReport

既有月結查詢資源；本期不新增重跑 endpoint，確認後查詢即反映新結果。

### 對應 User Story

| US | 描述 |
| --- | --- |
| US3 | 以既有月結報表核對更正後結果 |

### 實體形狀（欄位 + 範例資料）

> 與資料實體 DDL Mapping。

```json
{
  "month": "2026-08",
  "rows": [
    {
      "overtime_record_id": 1001,
      "employee_no": "A02301",
      "employee_name": "陳家豪",
      "work_date": "2026-08-08",
      "raw_minutes": 110,
      "payable_minutes": 105,
      "overtime_pay": 607
    }
  ]
}
```

欄位說明（非型別定義）：

| 欄位 | 說明 |
| --- | --- |
| `month` | 查詢月份 `YYYY-MM` |
| `rows` | 該月加班列與重算結果 |

### Endpoint：`GET /reports/monthly`

| 項目 | 內容 |
| --- | --- |
| 契約案例 | `API-005-C1`、`API-005-C2` |
| 對應 FR | - **US3-FR1**：查詢對應月份反映已生效更正<br>- **US3-FR2**：不新增重跑按鈕／流程 |
| 說明 | 既有月結報表查詢（沿用） |
| 設計備註 | 僅 query `month`；即時依生效日規則計算；無 regenerate endpoint |

#### Parameters

| 位置 | 名稱 | 必填 | 範例 |
| --- | --- | --- | --- |
| query | month | 是 | 2026-08 |

#### Request body

無

#### Responses

##### 200 OK — 契約案例 API-005-C1

```json
{
  "month": "2026-08",
  "rows": [
    {
      "overtime_record_id": 1001,
      "employee_no": "A02301",
      "employee_name": "陳家豪",
      "work_date": "2026-08-08",
      "raw_minutes": 110,
      "payable_minutes": 105,
      "overtime_pay": 607
    }
  ]
}
```

##### 400 Bad Request — 契約案例 API-005-C2

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "month must be YYYY-MM",
    "details": []
  }
}
```

#### 測試規劃

| 契約案例 | 情境 | 預期 Status |
| --- | --- | --- |
| API-005-C1 | 查詢 8 月看到更新後結果 | 200 |
| API-005-C2 | 月份格式錯誤 | 400 |

---

## 可機械驗證契約

以下 JSON 是前端 Mock、後端契約測試與完全端對端證據共同使用的單一契約來源。

```json
{
  "version": 1,
  "contracts": [
    {
      "contract_id": "API-001-C1",
      "user_story": "US-1",
      "required_evidence": ["backend-contract", "frontend-mock", "integration"],
      "method": "GET",
      "path": "/payrolls/{id}/correction",
      "status": 200,
      "request": {"type": "null"},
      "response": {
        "type": "object",
        "required": ["overtime_record_id", "started_at", "ended_at", "break_minutes", "hourly_rate", "billing_unit_minutes", "remainder_policy", "effective_from"],
        "properties": {
          "overtime_record_id": {"type": "integer"},
          "employee_no": {"type": "string"},
          "employee_name": {"type": "string"},
          "company_name": {"type": "string"},
          "work_date": {"type": "string"},
          "started_at": {"type": "string"},
          "ended_at": {"type": "string"},
          "break_minutes": {"type": "integer"},
          "hourly_rate": {"type": "integer"},
          "billing_unit_minutes": {"type": "integer"},
          "remainder_policy": {"type": "string", "enum": ["floor", "half_up", "ceil"]},
          "effective_from": {"type": "string"},
          "reason": {"type": "string"}
        }
      }
    },
    {
      "contract_id": "API-001-C2",
      "user_story": "US-1",
      "required_evidence": ["backend-contract"],
      "method": "GET",
      "path": "/payrolls/{id}/correction",
      "status": 404,
      "request": {"type": "null"},
      "response": {
        "type": "object",
        "required": ["error"],
        "properties": {
          "error": {
            "type": "object",
            "required": ["code", "message", "details"],
            "properties": {
              "code": {"type": "string", "const": "NOT_FOUND"},
              "message": {"type": "string"},
              "details": {"type": "array"}
            }
          }
        }
      }
    },
    {
      "contract_id": "API-001-C3",
      "user_story": "US-2",
      "required_evidence": ["backend-contract", "frontend-mock"],
      "method": "GET",
      "path": "/payrolls/{id}/correction",
      "status": 200,
      "request": {"type": "null"},
      "response": {
        "type": "object",
        "required": ["overtime_record_id", "started_at", "ended_at", "break_minutes", "hourly_rate", "billing_unit_minutes", "remainder_policy", "effective_from"],
        "properties": {
          "overtime_record_id": {"type": "integer"},
          "employee_no": {"type": "string"},
          "employee_name": {"type": "string"},
          "company_name": {"type": "string"},
          "work_date": {"type": "string"},
          "started_at": {"type": "string"},
          "ended_at": {"type": "string"},
          "break_minutes": {"type": "integer"},
          "hourly_rate": {"type": "integer"},
          "billing_unit_minutes": {"type": "integer"},
          "remainder_policy": {"type": "string", "enum": ["floor", "half_up", "ceil"]},
          "effective_from": {"type": "string"},
          "reason": {"type": "string"}
        }
      }
    },
    {
      "contract_id": "API-002-C1",
      "user_story": "US-1",
      "required_evidence": ["backend-contract", "frontend-mock", "integration"],
      "method": "POST",
      "path": "/payrolls/{id}/correction/preview",
      "status": 200,
      "request": {
        "type": "object",
        "required": ["started_at", "ended_at", "break_minutes", "hourly_rate", "billing_unit_minutes", "remainder_policy", "effective_from", "reason"],
        "properties": {
          "started_at": {"type": "string"},
          "ended_at": {"type": "string"},
          "break_minutes": {"type": "integer"},
          "hourly_rate": {"type": "integer"},
          "billing_unit_minutes": {"type": "integer"},
          "remainder_policy": {"type": "string", "enum": ["floor", "half_up", "ceil"]},
          "effective_from": {"type": "string"},
          "reason": {"type": "string"}
        },
        "additionalProperties": false
      },
      "response": {
        "type": "object",
        "required": ["token", "overtime_record_id", "before", "after"],
        "properties": {
          "token": {"type": "string"},
          "overtime_record_id": {"type": "integer"},
          "expires_at": {"type": "string"},
          "before": {"type": "object"},
          "after": {"type": "object"}
        }
      }
    },
    {
      "contract_id": "API-002-C2",
      "user_story": "US-1",
      "required_evidence": ["backend-contract"],
      "method": "POST",
      "path": "/payrolls/{id}/correction/preview",
      "status": 400,
      "request": {
        "type": "object",
        "properties": {
          "started_at": {"type": "string"},
          "ended_at": {"type": "string"},
          "break_minutes": {"type": "integer"},
          "hourly_rate": {"type": "integer"},
          "billing_unit_minutes": {"type": "integer"},
          "remainder_policy": {"type": "string"},
          "effective_from": {"type": "string"},
          "reason": {"type": "string"}
        }
      },
      "response": {
        "type": "object",
        "required": ["error"],
        "properties": {
          "error": {
            "type": "object",
            "required": ["code", "message", "details"],
            "properties": {
              "code": {"type": "string", "const": "VALIDATION_ERROR"},
              "message": {"type": "string"},
              "details": {"type": "array"}
            }
          }
        }
      }
    },
    {
      "contract_id": "API-002-C3",
      "user_story": "US-2",
      "required_evidence": ["backend-contract", "frontend-mock", "integration"],
      "method": "POST",
      "path": "/payrolls/{id}/correction/preview",
      "status": 200,
      "request": {
        "type": "object",
        "required": ["started_at", "ended_at", "break_minutes", "hourly_rate", "billing_unit_minutes", "remainder_policy", "effective_from", "reason"],
        "properties": {
          "started_at": {"type": "string"},
          "ended_at": {"type": "string"},
          "break_minutes": {"type": "integer"},
          "hourly_rate": {"type": "integer"},
          "billing_unit_minutes": {"type": "integer"},
          "remainder_policy": {"type": "string", "enum": ["floor", "half_up", "ceil"]},
          "effective_from": {"type": "string"},
          "reason": {"type": "string"}
        },
        "additionalProperties": false
      },
      "response": {
        "type": "object",
        "required": ["token", "overtime_record_id", "before", "after"],
        "properties": {
          "token": {"type": "string"},
          "overtime_record_id": {"type": "integer"},
          "expires_at": {"type": "string"},
          "before": {"type": "object"},
          "after": {"type": "object"}
        }
      }
    },
    {
      "contract_id": "API-003-C1",
      "user_story": "US-2",
      "required_evidence": ["backend-contract", "frontend-mock", "integration"],
      "method": "POST",
      "path": "/payrolls/{id}/correction/confirm",
      "status": 200,
      "request": {
        "type": "object",
        "required": ["token"],
        "properties": {"token": {"type": "string"}},
        "additionalProperties": false
      },
      "response": {
        "type": "object",
        "required": ["overtime_record_id", "correction_id", "confirmed_at"],
        "properties": {
          "overtime_record_id": {"type": "integer"},
          "correction_id": {"type": "integer"},
          "confirmed_at": {"type": "string"}
        }
      }
    },
    {
      "contract_id": "API-003-C2",
      "user_story": "US-2",
      "required_evidence": ["backend-contract"],
      "method": "POST",
      "path": "/payrolls/{id}/correction/confirm",
      "status": 409,
      "request": {
        "type": "object",
        "required": ["token"],
        "properties": {"token": {"type": "string"}},
        "additionalProperties": false
      },
      "response": {
        "type": "object",
        "required": ["error"],
        "properties": {
          "error": {
            "type": "object",
            "required": ["code", "message", "details"],
            "properties": {
              "code": {"type": "string", "const": "CONFLICT"},
              "message": {"type": "string"},
              "details": {"type": "array"}
            }
          }
        }
      }
    },
    {
      "contract_id": "API-003-C3",
      "user_story": "US-2",
      "required_evidence": ["backend-contract"],
      "method": "POST",
      "path": "/payrolls/{id}/correction/confirm",
      "status": 404,
      "request": {
        "type": "object",
        "required": ["token"],
        "properties": {"token": {"type": "string"}},
        "additionalProperties": false
      },
      "response": {
        "type": "object",
        "required": ["error"],
        "properties": {
          "error": {
            "type": "object",
            "required": ["code", "message", "details"],
            "properties": {
              "code": {"type": "string", "const": "NOT_FOUND"},
              "message": {"type": "string"},
              "details": {"type": "array"}
            }
          }
        }
      }
    },
    {
      "contract_id": "API-004-C1",
      "user_story": "US-2",
      "required_evidence": ["backend-contract", "frontend-mock", "integration"],
      "method": "POST",
      "path": "/payrolls/{id}/correction/cancel",
      "status": 200,
      "request": {
        "type": "object",
        "required": ["token"],
        "properties": {"token": {"type": "string"}},
        "additionalProperties": false
      },
      "response": {
        "type": "object",
        "required": ["cancelled", "overtime_record_id"],
        "properties": {
          "cancelled": {"type": "boolean", "const": true},
          "overtime_record_id": {"type": "integer"}
        }
      }
    },
    {
      "contract_id": "API-004-C2",
      "user_story": "US-2",
      "required_evidence": ["backend-contract"],
      "method": "POST",
      "path": "/payrolls/{id}/correction/cancel",
      "status": 404,
      "request": {
        "type": "object",
        "required": ["token"],
        "properties": {"token": {"type": "string"}},
        "additionalProperties": false
      },
      "response": {
        "type": "object",
        "required": ["error"],
        "properties": {
          "error": {
            "type": "object",
            "required": ["code", "message", "details"],
            "properties": {
              "code": {"type": "string", "const": "NOT_FOUND"},
              "message": {"type": "string"},
              "details": {"type": "array"}
            }
          }
        }
      }
    },
    {
      "contract_id": "API-005-C1",
      "user_story": "US-3",
      "required_evidence": ["backend-contract", "frontend-mock", "integration"],
      "method": "GET",
      "path": "/reports/monthly",
      "status": 200,
      "request": {"type": "null"},
      "response": {
        "type": "object",
        "required": ["month", "rows"],
        "properties": {
          "month": {"type": "string"},
          "rows": {"type": "array"}
        }
      }
    },
    {
      "contract_id": "API-005-C2",
      "user_story": "US-3",
      "required_evidence": ["backend-contract"],
      "method": "GET",
      "path": "/reports/monthly",
      "status": 400,
      "request": {"type": "null"},
      "response": {
        "type": "object",
        "required": ["error"],
        "properties": {
          "error": {
            "type": "object",
            "required": ["code", "message", "details"],
            "properties": {
              "code": {"type": "string", "const": "VALIDATION_ERROR"},
              "message": {"type": "string"},
              "details": {"type": "array"}
            }
          }
        }
      }
    }
  ]
}
```

## 追溯總表（快速 Review）

| Endpoint | 契約案例 | US | FR |
| --- | --- | --- | --- |
| `GET /payrolls/{id}/correction` | API-001-C1, API-001-C2, API-001-C3 | US1, US2 | US1-FR1, US1-FR2, US1-FR3, US2-FR3, US2-FR4 |
| `POST /payrolls/{id}/correction/preview` | API-002-C1, API-002-C2, API-002-C3 | US1, US2 | US1-FR1, US1-FR3, US1-FR4, US2-FR1, US2-FR2 |
| `POST /payrolls/{id}/correction/confirm` | API-003-C1, API-003-C2, API-003-C3 | US2 | US2-FR3, GR-001, GR-002 |
| `POST /payrolls/{id}/correction/cancel` | API-004-C1, API-004-C2 | US2 | US2-FR4 |
| `GET /reports/monthly` | API-005-C1, API-005-C2 | US3 | US3-FR1, US3-FR2 |

## 假設

- 路徑以契約邏輯資源表達；PHP MVC 實作可對應 `PayrollsController::edit/preview/confirm/cancel` 與既有 `ReportsController::monthly`，server-rendered 頁面提交相同欄位
- 本期無獨立前端 SPA；Playwright 前端 Scenario 依本契約做 API Mock，整合（完全端對端）才停用 Mock 連真 PHP。成功路徑契約（API-001-C1／C3、API-002-C1／C3、API-003-C1、API-004-C1、API-005-C1）的 `required_evidence` 含 `frontend-mock`；錯誤碼契約仍以後端 `backend-contract` 為主
- 預覽金額由伺服器計算；不提供前端自算公式 endpoint
- 確認成功後同客戶其他 ≥ 生效日加班透過既有查詢／月結反映，不另提供批量預覽 API
