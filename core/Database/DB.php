<?php

namespace Core\Database;

use PDO;
use PDOException;

class DB
{
    private static ?PDO $connection = null;

    public static function connect(): PDO
    {
        if (self::$connection === null) {
            $cfg = require ROOT_PATH . '/config/database.php';

            $dsn = "mysql:host={$cfg['host']};dbname={$cfg['database']};charset={$cfg['charset']}";

            try {
                self::$connection = new PDO($dsn, $cfg['username'], $cfg['password'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                $cfg = require ROOT_PATH . '/config/app.php';
                if ($cfg['debug']) {
                    die("Database connection failed: " . $e->getMessage());
                }
                error_log("DB connection failed: " . $e->getMessage());
                die("Service temporarily unavailable. Please try again later.");
            }
        }

        return self::$connection;
    }

    /** Close the singleton (e.g. after CLI migrate changes PDO attributes). */
    public static function disconnect(): void
    {
        self::$connection = null;
    }

    public static function query(string $sql, array $bindings = []): array
    {
        $stmt = self::connect()->prepare($sql);
        $stmt->execute($bindings);
        return $stmt->fetchAll();
    }

    public static function first(string $sql, array $bindings = []): ?array
    {
        $stmt = self::connect()->prepare($sql);
        $stmt->execute($bindings);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public static function execute(string $sql, array $bindings = []): bool
    {
        $stmt = self::connect()->prepare($sql);
        return $stmt->execute($bindings);
    }

    public static function lastInsertId(): string
    {
        return self::connect()->lastInsertId();
    }

    public static function beginTransaction(): void
    {
        self::connect()->beginTransaction();
    }

    public static function commit(): void
    {
        self::connect()->commit();
    }

    public static function rollback(): void
    {
        self::connect()->rollBack();
    }
}
