<?php

namespace App\Models;

use Core\Database\Model;
use Core\Database\DB;

class Transaction extends Model
{
    protected static string $table = 'transactions';

    public static function findByReference(string $reference): ?array
    {
        return static::firstWhere('reference', $reference);
    }

    public static function forUser(int $userId, int $limit = 20): array
    {
        return DB::query(
            "SELECT * FROM " . static::$table . " WHERE user_id = ? ORDER BY created_at DESC LIMIT ?",
            [$userId, $limit]
        );
    }

    public static function completed(): array
    {
        return static::where('status', 'completed');
    }

    public static function pending(): array
    {
        return static::where('status', 'pending');
    }

    public static function totalAmount(string $status = 'completed'): float
    {
        $row = DB::first(
            "SELECT COALESCE(SUM(amount), 0) AS total FROM " . static::$table . " WHERE status = ?",
            [$status]
        );
        return (float) ($row['total'] ?? 0);
    }
}
