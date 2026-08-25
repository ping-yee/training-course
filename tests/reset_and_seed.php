<?php
/**
 * 重置測試資料（TRUNCATE 業務表後重播 seed）。
 * 用法：docker compose exec -T legacy-web php tests/reset_and_seed.php
 */

require_once dirname(__DIR__) . '/app/config/bootstrap.php';

$pdo = Database::connection();
$seedPath = APP . '/config/seed.sql';
if (!is_readable($seedPath)) {
    fwrite(STDERR, "seed.sql not readable\n");
    exit(1);
}

$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
$tables = array(
    'overtime_correction_drafts',
    'overtime_corrections',
    'employee_hourly_rate_versions',
    'company_payroll_rule_versions',
    'overtime_records',
    'employees',
    'companies',
);
foreach ($tables as $table) {
    $pdo->exec('TRUNCATE TABLE ' . $table);
}
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');

$sql = file_get_contents($seedPath);
$pdo->exec($sql);
echo "reset_and_seed ok\n";
exit(0);
