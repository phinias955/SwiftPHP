<?php

namespace Core\Auth;

use Core\Database\DB;

class Auth
{
    private static string $table = 'users';

    public static function boot(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // ── Register ──────────────────────────────────────────────────────────────

    public static function register(array $data): bool
    {
        self::boot();

        // Whitelist columns to prevent injection via arbitrary array keys
        $data = array_intersect_key($data, array_flip(['name', 'email', 'password']));

        // Check if email exists
        $existing = DB::first("SELECT id FROM " . self::$table . " WHERE email = ?", [$data['email']]);
        if ($existing) {
            return false;
        }

        $data['password']   = password_hash($data['password'], PASSWORD_BCRYPT);
        $data['created_at'] = date('Y-m-d H:i:s');

        $columns      = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        DB::execute(
            "INSERT INTO " . self::$table . " ($columns) VALUES ($placeholders)",
            array_values($data)
        );

        return true;
    }

    // ── Login ─────────────────────────────────────────────────────────────────

    public static function attempt(string $email, string $password): bool
    {
        self::boot();

        $user = DB::first("SELECT * FROM " . self::$table . " WHERE email = ? LIMIT 1", [$email]);

        if ($user && password_verify($password, $user['password'])) {
            unset($user['password']); // don't store password in session
            $_SESSION['auth_user'] = $user;
            $_SESSION['auth_token'] = bin2hex(random_bytes(32));
            return true;
        }

        return false;
    }

    // ── Check ─────────────────────────────────────────────────────────────────

    public static function check(): bool
    {
        self::boot();
        return isset($_SESSION['auth_user']);
    }

    public static function user(): ?array
    {
        self::boot();
        return $_SESSION['auth_user'] ?? null;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    // ── Logout ────────────────────────────────────────────────────────────────

    public static function logout(): void
    {
        self::boot();
        unset($_SESSION['auth_user'], $_SESSION['auth_token']);
        session_destroy();
    }

    // ── Password Reset ────────────────────────────────────────────────────────

    public static function generateResetToken(string $email): ?string
    {
        $user = DB::first("SELECT id FROM " . self::$table . " WHERE email = ?", [$email]);
        if (!$user) return null;

        $token   = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        DB::execute(
            "UPDATE " . self::$table . " SET reset_token = ?, reset_token_expires = ? WHERE email = ?",
            [$token, $expires, $email]
        );

        return $token;
    }

    public static function resetPassword(string $token, string $newPassword): bool
    {
        $user = DB::first(
            "SELECT id FROM " . self::$table . " WHERE reset_token = ? AND reset_token_expires > NOW()",
            [$token]
        );

        if (!$user) return false;

        DB::execute(
            "UPDATE " . self::$table . " SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE id = ?",
            [password_hash($newPassword, PASSWORD_BCRYPT), $user['id']]
        );

        return true;
    }
}
