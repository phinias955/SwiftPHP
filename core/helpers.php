<?php

// ── View helper ────────────────────────────────────────────────────────────
function view(string $template, array $data = []): void
{
    extract($data);
    include VIEW_PATH . '/' . $template . '.php';
}

// ── URL helper ─────────────────────────────────────────────────────────────
function url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $base = rtrim((require ROOT_PATH . '/config/app.php')['url'], '/');
    }
    return $base . '/' . ltrim($path, '/');
}

// ── Dump & die ─────────────────────────────────────────────────────────────
function dd(mixed ...$vars): void
{
    echo '<pre style="background:#1a1a2e;color:#e2e8f0;padding:20px;font-size:13px;">';
    foreach ($vars as $var) {
        var_dump($var);
    }
    echo '</pre>';
    exit;
}

// ── CSRF token ─────────────────────────────────────────────────────────────
function csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

// ── Old input ─────────────────────────────────────────────────────────────
function old(string $key, string $default = ''): string
{
    return htmlspecialchars($_POST[$key] ?? $default);
}

// ── Flash messages ─────────────────────────────────────────────────────────
function flash(string $key, ?string $message = null): ?string
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $value;
}

// ── Format TZS currency ───────────────────────────────────────────────────
function tzs(float $amount): string
{
    return 'TZS ' . number_format($amount, 2);
}

// ── Environment ───────────────────────────────────────────────────────────
function env(string $key, mixed $default = null): mixed
{
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

// ── Sanitize output ───────────────────────────────────────────────────────
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
