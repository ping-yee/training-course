# UI 計畫：加班資料與計薪方式更正功能

**功能分支**: `001-overtime-correction`
**建立日期**: 2026-08-25
**狀態**: 草稿

## 視覺方向

- 風格來源：`既有 HRM 後台（app/webroot/css/style.css：藍系系統抬頭、灰底工作區、表格表單）`
- 本次風格結論：`延續既有後台資訊密度與配色，不另開現代 SPA 視覺`
- 視覺重點：`修改表單欄位清楚、預覽前後對照可掃讀、確認前標示尚未生效`
- 審美原則：`實用、對齊、低裝飾；重點差異用對照列而非卡片堆疊`

---

## 操作流程

### 使用者故事 1：在現有後台更正加班資料與計薪方式

後台使用者從加班薪資明細進入修改頁，填寫加班與計薪相關欄位後送出預覽。

```mermaid
sequenceDiagram
    actor U as 後台使用者
    participant V as 加班明細
    participant E as 更正修改頁
    U->>V: 開啟單筆加班明細
    U->>E: 點「更正加班／計薪」
    E-->>U: 顯示現值表單
    U->>E: 調整欄位並送出預覽
```

對應：

- **US-1** 在現有後台更正加班資料與計薪方式
- **US1-FR1** 修改頁可調整加班與計薪相關欄位（含更正原因）
- **US1-FR2** 同一流程調整該員工時薪
- **US1-FR3** 未滿單位三種處理與客戶計薪單位／生效日
- **US1-FR4** 同一流程同時處理加班欄位與時薪／計薪方式
- **AC-1-1** 以遠峰零售 A02301／2026-08-08 完成欄位調整並可進入預覽
- **AC-1-2** 可選擇向下捨去／四捨五入／直接進位作為本次輸入

---

### 使用者故事 2：預覽本筆差異後再正式確認變更

使用者在預覽頁核對本筆前後差異，確認生效或中止／返回修改。

```mermaid
sequenceDiagram
    actor U as 後台使用者
    participant P as 預覽頁
    participant V as 加班明細
    U->>P: 進入本筆差異預覽
    alt 確認
        U->>P: 正式確認
        P-->>V: 導回明細（已生效）
    else 返回修改
        U->>P: 返回修改
    else 中止
        U->>P: 中止更正
        P-->>V: 導回明細（未生效）
    end
```

對應：

- **US-2** 預覽本筆差異後再正式確認變更
- **US2-FR1** 正式確認前提供本筆前後差異預覽
- **US2-FR2** 預覽只針對目前這筆加班
- **US2-FR3** 確認後才永久生效
- **US2-FR4** 可返回修改或中止且不永久保存
- **AC-2-1** 預覽顯示本筆前後差異且不列其他加班
- **AC-2-2** 確認後永久生效；中止則不保存

---

### 使用者故事 3：以既有月結報表核對更正後結果

確認後進入既有月結報表選月份核對。

```mermaid
sequenceDiagram
    actor U as 後台使用者
    participant R as 加班月結報表
    U->>R: 選擇 2026-08
    R-->>U: 顯示更新後分鐘與金額
```

對應：

- **US-3** 以既有月結報表核對更正後結果
- **US3-FR1** 查詢對應月份反映已生效更正
- **US3-FR2** 不新增重新產生月結流程
- **AC-3-1** 選擇 2026-08 即可看到更新後結果且無需重跑按鈕

---

## 頁面設計

### 頁面：加班薪資明細（P-VIEW）

- 對應雛形檔案：`ui/index.html`
- 進入條件：由加班列表點入既有單筆明細；為產品入口

#### 職責

- 顯示單筆加班與計薪結果
- 提供進入更正流程的入口

#### 頁面編排

```mermaid
flowchart TB
    H[系統抬頭／導覽]
    M[明細欄位表]
    A[操作：更正加班／計薪]
    H --> M --> A
```

延續既有明細資訊密度；更正入口放在主操作區。

#### 呈現內容

- 客戶、員工、工作日、加班起迄、休息、時薪、計薪分鐘、加班費
- 按鈕文案：「更正加班／計薪」

#### 操作 Flow

```mermaid
sequenceDiagram
    actor U as 使用者
    participant V as 明細頁
    participant E as 修改頁
    U->>V: 檢視明細
    U->>E: 點更正加班／計薪
```

#### 狀態

| 狀態 ID | 觸發時間 | 畫面文案 |
| --- | --- | --- |
| view-default | 進入明細 | （無額外提示） |
| view-confirmed | 自預覽確認返回 | 更正已生效 |
| view-cancelled | 自預覽中止返回 | 已取消本次更正，資料未變更 |

#### 導覽

| 操作 | 前往頁面 |
| --- | --- |
| 更正加班／計薪 | 更正修改頁（P-EDIT） |
| 月結報表 | 加班月結報表（P-MONTHLY） |

#### API 對應

| 使用者操作 | API | 說明 |
| --- | --- | --- |
| 載入明細 | （既有明細頁資料；契約可對 `GET /payrolls/{id}/correction` 現值） | 顯示現況 |
| 進入更正 | `GET /payrolls/{id}/correction` | 帶入修改頁 |

---

### 頁面：更正修改頁（P-EDIT）

- 對應雛形檔案：`ui/edit.html`
- 進入條件：自明細點更正；或自預覽返回修改

#### 職責

- 編輯加班欄位、員工時薪、客戶計薪方式、生效日、更正原因
- 送出後進入預覽（尚未永久生效）

#### 頁面編排

```mermaid
flowchart TB
    H[頁首：更正加班／計薪]
    F[表單欄位區]
    B[預覽差異／取消]
    H --> F --> B
```

單欄表單；計薪相關欄位與加班欄位同頁。

#### 呈現內容

- 唯讀：客戶、員工、工作日
- 可編：加班開始、加班結束、休息扣除、員工時薪、計薪單位、未滿單位處理、生效日、更正原因
- 按鈕：「預覽差異」「取消」

#### 操作 Flow

```mermaid
sequenceDiagram
    actor U as 使用者
    participant E as 修改頁
    participant P as 預覽頁
    participant V as 明細頁
    U->>E: 填寫欄位
    U->>P: 預覽差異
    U->>V: 取消
```

#### 狀態

| 狀態 ID | 觸發時間 | 畫面文案 |
| --- | --- | --- |
| edit-default | 進入修改頁 | 請調整需要更正的欄位。送出預覽前不會永久生效。 |
| edit-invalid | 驗證失敗 | 請修正標示的欄位後再預覽。 |

#### 導覽

| 操作 | 前往頁面 |
| --- | --- |
| 預覽差異 | 更正預覽頁（P-PREVIEW） |
| 取消 | 加班薪資明細（P-VIEW） |

#### API 對應

| 使用者操作 | API | 說明 |
| --- | --- | --- |
| 載入 | `GET /payrolls/{id}/correction` | 填入現值 |
| 預覽差異 | `POST /payrolls/{id}/correction/preview` | 建立 draft 並進預覽 |

---

### 頁面：更正預覽頁（P-PREVIEW）

- 對應雛形檔案：`ui/preview.html`
- 進入條件：修改頁預覽成功

#### 職責

- 只顯示目前這筆加班的修改前／後差異
- 提供確認、返回修改、中止

#### 頁面編排

```mermaid
flowchart TB
    W[尚未生效提示]
    T[前後對照表]
    B[確認變更／返回修改／中止更正]
    W --> T --> B
```

#### 呈現內容

- 提示：「以下差異尚未永久生效，請確認後再送出。」
- 對照列至少含：加班結束、員工時薪、計薪單位、未滿單位處理、更正原因、計薪分鐘、加班費
- 不列出其他加班筆

#### 操作 Flow

```mermaid
sequenceDiagram
    actor U as 使用者
    participant P as 預覽頁
    participant E as 修改頁
    participant V as 明細頁
    U->>V: 確認變更
    U->>E: 返回修改
    U->>V: 中止更正
```

#### 狀態

| 狀態 ID | 觸發時間 | 畫面文案 |
| --- | --- | --- |
| preview-default | 進入預覽 | 以下差異尚未永久生效，請確認後再送出。 |
| preview-conflict | 確認時 409 | 原加班資料已變更，請返回重新預覽。 |

#### 導覽

| 操作 | 前往頁面 |
| --- | --- |
| 確認變更 | 加班薪資明細（P-VIEW，已生效） |
| 返回修改 | 更正修改頁（P-EDIT） |
| 中止更正 | 加班薪資明細（P-VIEW，未生效） |

#### API 對應

| 使用者操作 | API | 說明 |
| --- | --- | --- |
| 確認變更 | `POST /payrolls/{id}/correction/confirm` | 永久生效 |
| 中止更正 | `POST /payrolls/{id}/correction/cancel` | 刪除 draft |
| 返回修改 | （保留 draft／輸入，不呼叫 confirm） | 回到修改頁 |

---

### 頁面：加班月結報表（P-MONTHLY）

- 對應雛形檔案：`ui/monthly.html`
- 進入條件：導覽進入既有月結；確認更正後可來核對

#### 職責

- 依月份查詢顯示更新後結果
- 不提供重新產生按鈕

#### 頁面編排

```mermaid
flowchart TB
    Q[月份查詢]
    T[月結明細表]
    Q --> T
```

#### 呈現內容

- 月份選擇、查詢
- 明細列：員工、工作日、原始分鐘、計薪分鐘、加班費
- 無「重新產生月結」按鈕

#### 操作 Flow

```mermaid
sequenceDiagram
    actor U as 使用者
    participant R as 月結頁
    U->>R: 選擇月份並查詢
    R-->>U: 顯示結果
```

#### 狀態

| 狀態 ID | 觸發時間 | 畫面文案 |
| --- | --- | --- |
| monthly-default | 查有資料 | （表格列） |
| monthly-empty | 該月無資料 | 此月份沒有加班資料。 |

#### 導覽

| 操作 | 前往頁面 |
| --- | --- |
| 返回明細 | 加班薪資明細（P-VIEW） |

#### API 對應

| 使用者操作 | API | 說明 |
| --- | --- | --- |
| 查詢月份 | `GET /reports/monthly?month=` | 即時計算結果 |

---

### 頁面總覽（導覽關係）

```mermaid
flowchart LR
    V[P-VIEW 明細] --> E[P-EDIT 修改]
    E --> P[P-PREVIEW 預覽]
    P -->|確認／中止| V
    P -->|返回| E
    V --> R[P-MONTHLY 月結]
```

| 頁面 | 主要 US | 雛形 |
| --- | --- | --- |
| 加班薪資明細（P-VIEW） | US1, US2 | `ui/index.html` |
| 更正修改頁（P-EDIT） | US1 | `ui/edit.html` |
| 更正預覽頁（P-PREVIEW） | US2 | `ui/preview.html` |
| 加班月結報表（P-MONTHLY） | US3 | `ui/monthly.html` |

---

## 雛形輸出規劃

- 多頁入口：`ui/index.html` 為加班薪資明細（產品入口）
- 預計輸出檔案：`ui/index.html`、`ui/edit.html`、`ui/preview.html`、`ui/monthly.html`、`ui/app.css`
- 換頁原則：真實產品換頁才拆檔；狀態用 query 僅供 Review
- 假資料策略：遠峰零售 C023、A02301 陳家豪、2026-08-08、18:00–19:25→19:50、時薪 240→260、單位 30→15、四捨五入→向下捨去
- 互動原則：表單連結換頁；預覽頁三按鈕可點
- 內容原則：只放產品文案與假資料，不寫 US／API 說明
- Review 目標：走完 明細→修改→預覽→確認／中止，並可到月結核對
- 雛形狀態切換（給 Review／對齊用，非正式產品 URL）：
  - `ui/index.html?toast=confirmed` → `view-confirmed`
  - `ui/index.html?toast=cancelled` → `view-cancelled`
  - `ui/edit.html?invalid=1` → `edit-invalid`
  - `ui/preview.html?conflict=1` → `preview-conflict`
  - `ui/monthly.html?empty=1` → `monthly-empty`

---

## 假設

- 導覽與抬頭沿用既有後台資訊架構用詞（加班薪資、月結報表）
- 時間輸入以 `HH:MM` 顯示，與既有頁面習慣一致
- 預覽頁不提供「匯出差異」等規格未要求操作
