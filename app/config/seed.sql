SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO companies (id, name, payroll_code, note) VALUES
    (17, '山嵐餐飲', 'C017', '加班以 15 分鐘為計薪單位。'),
    (23, '遠峰零售', 'C023', '加班以 30 分鐘為計薪單位。'),
    (31, '海岳物流', 'C031', '有跨日班別與休息扣除。');

INSERT INTO employees (id, company_id, employee_no, name, hourly_rate) VALUES
    (101, 17, 'A01701', '林怡君', 210),
    (102, 23, 'A02301', '陳家豪', 240),
    (103, 31, 'A03101', '張雅雯', 225);

INSERT INTO overtime_records
    (id, employee_id, work_date, started_at, ended_at, break_minutes, status, note)
VALUES
    (1, 101, '2026-07-15', '2026-07-15 18:00:00', '2026-07-15 19:23:00', 0, 'calculated', '平日延長工時。'),
    (2, 102, '2026-07-20', '2026-07-20 18:00:00', '2026-07-20 19:25:00', 0, 'calculated', '平日延長工時。'),
    (3, 103, '2026-07-28', '2026-07-28 22:00:00', '2026-07-29 00:40:00', 30, 'calculated', '跨日班別，扣除休息 30 分鐘。'),
    (4, 102, '2026-08-08', '2026-08-08 18:00:00', '2026-08-08 19:25:00', 0, 'calculated', '平日延長工時。'),
    (5, 101, '2026-08-09', '2026-08-09 18:00:00', '2026-08-09 18:23:00', 0, 'calculated', '平日延長工時。');
