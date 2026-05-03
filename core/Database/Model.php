<?php

namespace Core\Database;

class Model
{
    protected static string $table  = '';
    protected static string $primaryKey = 'id';

    // ── Fetch ─────────────────────────────────────────────────────────────────

    public static function all(): array
    {
        return DB::query("SELECT * FROM " . static::$table);
    }

    public static function find(int|string $id): ?array
    {
        return DB::first(
            "SELECT * FROM " . static::$table . " WHERE " . static::$primaryKey . " = ? LIMIT 1",
            [$id]
        );
    }

    public static function where(string $column, mixed $value): array
    {
        static::assertSafeColumn($column);
        return DB::query(
            "SELECT * FROM " . static::$table . " WHERE `$column` = ?",
            [$value]
        );
    }

    public static function firstWhere(string $column, mixed $value): ?array
    {
        static::assertSafeColumn($column);
        return DB::first(
            "SELECT * FROM " . static::$table . " WHERE `$column` = ? LIMIT 1",
            [$value]
        );
    }

    // ── Write ─────────────────────────────────────────────────────────────────

    public static function create(array $data): string
    {
        $columns      = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $values       = array_values($data);

        DB::execute(
            "INSERT INTO " . static::$table . " ($columns) VALUES ($placeholders)",
            $values
        );

        return DB::lastInsertId();
    }

    public static function update(int|string $id, array $data): bool
    {
        array_walk($data, fn($v, $k) => static::assertSafeColumn($k));
        $set    = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($data)));
        $values = array_values($data);
        $values[] = $id;

        return DB::execute(
            "UPDATE " . static::$table . " SET $set WHERE " . static::$primaryKey . " = ?",
            $values
        );
    }

    public static function delete(int|string $id): bool
    {
        return DB::execute(
            "DELETE FROM " . static::$table . " WHERE " . static::$primaryKey . " = ?",
            [$id]
        );
    }

    public static function count(): int
    {
        $result = DB::first("SELECT COUNT(*) as total FROM " . static::$table);
        return (int) ($result['total'] ?? 0);
    }

    protected static function assertSafeColumn(string $col): void
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $col)) {
            throw new \InvalidArgumentException("Unsafe column name: $col");
        }
    }
}
