SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE schema_metadata (
    singleton TINYINT UNSIGNED NOT NULL,
    version INT UNSIGNED NOT NULL,
    PRIMARY KEY (singleton),
    CONSTRAINT chk_schema_singleton CHECK (singleton = 1),
    CONSTRAINT chk_schema_version CHECK (version = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_metadata (singleton, version) VALUES (1, 1);

CREATE TABLE companies (
    id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    payroll_code VARCHAR(20) NOT NULL,
    note TEXT NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_companies_payroll_code (payroll_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE employees (
    id INT UNSIGNED NOT NULL,
    company_id INT UNSIGNED NOT NULL,
    employee_no VARCHAR(20) NOT NULL,
    name VARCHAR(100) NOT NULL,
    hourly_rate INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_employees_employee_no (employee_no),
    KEY idx_employees_company_id (company_id),
    CONSTRAINT fk_employees_company
        FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE overtime_records (
    id INT UNSIGNED NOT NULL,
    employee_id INT UNSIGNED NOT NULL,
    work_date DATE NOT NULL,
    started_at DATETIME NOT NULL,
    ended_at DATETIME NOT NULL,
    break_minutes INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('pending', 'confirmed', 'calculated') NOT NULL DEFAULT 'calculated',
    note TEXT NOT NULL,
    PRIMARY KEY (id),
    KEY idx_overtime_employee_date (employee_id, work_date),
    KEY idx_overtime_work_date (work_date),
    CONSTRAINT fk_overtime_employee
        FOREIGN KEY (employee_id) REFERENCES employees (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
