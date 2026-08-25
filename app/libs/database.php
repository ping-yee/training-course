<?php

class Database
{
    private static $connection;

    public static function connection()
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = getenv('DB_HOST') ?: 'mysql';
        $port = getenv('DB_PORT') ?: '3306';
        $database = getenv('DB_DATABASE') ?: 'legacy_hrm';
        $username = getenv('DB_USERNAME') ?: 'legacy_hrm';
        $password = getenv('DB_PASSWORD') ?: 'legacy_hrm_dev';
        $dsn = 'mysql:host=' . $host
            . ';port=' . $port
            . ';dbname=' . $database
            . ';charset=utf8mb4';

        $connection = new PDO($dsn, $username, $password, array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ));

        self::validateApplicationSchema($connection);
        self::$connection = $connection;
        return $connection;
    }

    private static function validateApplicationSchema(PDO $connection)
    {
        $requiredTables = array('companies', 'employees', 'overtime_records', 'schema_metadata');
        $placeholders = implode(',', array_fill(0, count($requiredTables), '?'));
        $statement = $connection->prepare(
            'SELECT table_name
             FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_type = \'BASE TABLE\'
               AND table_name IN (' . $placeholders . ')
             ORDER BY table_name'
        );
        $statement->execute($requiredTables);
        $actualTables = $statement->fetchAll(PDO::FETCH_COLUMN);

        if ($actualTables !== $requiredTables) {
            throw new RuntimeException('MySQL 資料表尚未完成初始化。');
        }

        $metadataRows = $connection->query(
            'SELECT singleton, version FROM schema_metadata'
        )->fetchAll();
        if (count($metadataRows) !== 1
            || (string) $metadataRows[0]['singleton'] !== '1'
            || (string) $metadataRows[0]['version'] !== '1'
        ) {
            throw new RuntimeException('不支援的 MySQL schema version。');
        }
    }
}
