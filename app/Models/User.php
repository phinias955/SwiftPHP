<?php

namespace App\Models;

use Core\Database\Model;
use Core\Database\DB;

class User extends Model
{
    protected static string $table = 'users';

    public static function findByEmail(string $email): ?array
    {
        return static::firstWhere('email', $email);
    }

    public static function withResetToken(string $token): ?array
    {
        return DB::first(
            "SELECT * FROM " . static::$table . " WHERE reset_token = ? AND reset_token_expires > NOW() LIMIT 1",
            [$token]
        );
    }

    public static function recent(int $limit = 10): array
    {
        return DB::query(
            "SELECT id, name, email, created_at FROM " . static::$table . " ORDER BY created_at DESC LIMIT ?",
            [$limit]
        );
    }
}
