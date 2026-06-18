<?php

namespace App\Services;

use mysqli;
use mysqli_stmt;
use RuntimeException;

class MysqliDatabase
{
    private static ?mysqli $connection = null;

    public static function connection(): mysqli
    {
        if (! extension_loaded('mysqli')) {
            throw new RuntimeException(
                'PHP mysqli extension is not enabled. Enable extension=mysqli in your php.ini and restart the server.'
            );
        }

        if (self::$connection === null) {
            \mysqli_report(\MYSQLI_REPORT_ERROR | \MYSQLI_REPORT_STRICT);

            $host = config('database.connections.mysql.host', '127.0.0.1');
            $user = config('database.connections.mysql.username', 'root');
            $pass = config('database.connections.mysql.password', '');
            $name = config('database.connections.mysql.database', 'magerwa_vts');
            $port = (int) config('database.connections.mysql.port', 3306);

            self::$connection = new mysqli($host, $user, $pass, $name, $port);

            if (self::$connection->connect_error) {
                throw new RuntimeException('MySQL connection failed: ' . self::$connection->connect_error);
            }

            self::$connection->set_charset('utf8mb4');
        }

        return self::$connection;
    }

    public static function isDuplicateKey(mysqli $db): bool
    {
        return $db->errno === 1062;
    }

    public static function fetchAll(string $sql, string $types = '', array $params = []): array
    {
        $stmt = self::prepare($sql, $types, $params);

        try {
            $stmt->execute();
            $result = $stmt->get_result();
            $rows = $result ? $result->fetch_all(\MYSQLI_ASSOC) : [];

            if ($result) {
                $result->free();
            }

            return $rows;
        } finally {
            $stmt->close();
        }
    }

    public static function fetchOne(string $sql, string $types = '', array $params = []): ?array
    {
        $rows = self::fetchAll($sql, $types, $params);

        return $rows[0] ?? null;
    }

    public static function fetchValue(string $sql, string $types = '', array $params = []): mixed
    {
        $row = self::fetchOne($sql, $types, $params);

        return $row ? reset($row) : null;
    }

    public static function execute(string $sql, string $types = '', array $params = []): int
    {
        $stmt = self::prepare($sql, $types, $params);

        try {
            $stmt->execute();

            return $stmt->affected_rows;
        } finally {
            $stmt->close();
        }
    }

    public static function insert(string $sql, string $types = '', array $params = []): int
    {
        self::execute($sql, $types, $params);

        return (int) self::connection()->insert_id;
    }

    private static function prepare(string $sql, string $types, array $params): mysqli_stmt
    {
        $db = self::connection();
        $stmt = $db->prepare($sql);

        if (! $stmt) {
            throw new RuntimeException('Prepare failed: ' . $db->error);
        }

        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }

        return $stmt;
    }
}
