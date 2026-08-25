# DDL：加班資料與計薪方式更正功能

**功能分支**: `001-overtime-correction`
**建立日期**: 2026-08-25
**狀態**: 草稿
**對齊**: `system-analyze/data-plan.md`

## DDL

> 單一腳本、多表並以註解區隔。建表順序：`employee_hourly_rate_versions` → `company_payroll_rule_versions` → `overtime_corrections` → `overtime_correction_drafts`；並先 `ALTER overtime_records`。假設既有 `companies`／`employees`／`overtime_records` 已存在。

```sql
-- ========== overtime_records (alter) ==========
ALTER TABLE overtime_records
  ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP;

-- ========== employee_hourly_rate_versions ==========
CREATE TABLE employee_hourly_rate_versions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id INT UNSIGNED NOT NULL,
    effective_from DATE NOT NULL,
    hourly_rate INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ehrv_employee_effective (employee_id, effective_from),
    KEY idx_ehrv_employee_effective (employee_id, effective_from),
    CONSTRAINT fk_ehrv_employee
        FOREIGN KEY (employee_id) REFERENCES employees (id),
    CONSTRAINT chk_ehrv_hourly_rate CHECK (hourly_rate >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== company_payroll_rule_versions ==========
CREATE TABLE company_payroll_rule_versions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    company_id INT UNSIGNED NOT NULL,
    effective_from DATE NOT NULL,
    billing_unit_minutes SMALLINT UNSIGNED NOT NULL,
    remainder_policy ENUM('floor', 'half_up', 'ceil') NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cprv_company_effective (company_id, effective_from),
    KEY idx_cprv_company_effective (company_id, effective_from),
    CONSTRAINT fk_cprv_company
        FOREIGN KEY (company_id) REFERENCES companies (id),
    CONSTRAINT chk_cprv_unit CHECK (billing_unit_minutes > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== overtime_corrections ==========
CREATE TABLE overtime_corrections (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    overtime_record_id INT UNSIGNED NOT NULL,
    reason TEXT NOT NULL,
    effective_from DATE NOT NULL,
    before_snapshot JSON NOT NULL,
    after_snapshot JSON NOT NULL,
    confirmed_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_oc_overtime_record_id (overtime_record_id),
    KEY idx_oc_confirmed_at (confirmed_at),
    CONSTRAINT fk_oc_overtime_record
        FOREIGN KEY (overtime_record_id) REFERENCES overtime_records (id),
    CONSTRAINT chk_oc_reason CHECK (CHAR_LENGTH(TRIM(reason)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== overtime_correction_drafts ==========
CREATE TABLE overtime_correction_drafts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    token VARCHAR(64) NOT NULL,
    overtime_record_id INT UNSIGNED NOT NULL,
    payload JSON NOT NULL,
    source_snapshot JSON NOT NULL,
    expires_at DATETIME(6) NOT NULL,
    created_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ocd_token (token),
    KEY idx_ocd_overtime_record_id (overtime_record_id),
    KEY idx_ocd_expires_at (expires_at),
    CONSTRAINT fk_ocd_overtime_record
        FOREIGN KEY (overtime_record_id) REFERENCES overtime_records (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## 假設

- 引擎為 MySQL 8.0 InnoDB、`utf8mb4`；既有 `companies`／`employees`／`overtime_records` 已由環境初始化
- 本腳本描述目標 schema 增量；既有 Docker volume 另以可重跑 v1→v2 升級流程套用（含基準版本回填與 `schema_metadata.version = 2`），細節見 technical-research
- `FOREIGN KEY` 不使用 `ON DELETE CASCADE` 刪主檔，對齊 data-plan 設計脈絡
- `raw_minutes`／`payable_minutes`／`overtime_pay` 不建欄
- JSON 欄位以 MySQL `JSON` 型別落地，對齊 data-plan 的 TEXT／JSON 字串語意
