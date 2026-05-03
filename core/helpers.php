<?php

// ── View helper ────────────────────────────────────────────────────────────
function view(string $template, array $data = []): void
{
    extract($data);
    include VIEW_PATH . '/' . $template . '.php';
}

// ── URL helpers (subdirectory-safe) ────────────────────────────────────────

/** Web path prefix of the front controller, e.g. `/SwiftPHP/public` or ``. */
function base_path(): string
{
    $override = trim((string) ($_ENV['APP_BASE_PATH'] ?? getenv('APP_BASE_PATH') ?: ''), " \t\n\r\0\x0B\"'");
    if ($override !== '') {
        return '/' . trim($override, '/');
    }

    $appUrl = (string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: '');
    if ($appUrl !== '') {
        $path = parse_url($appUrl, PHP_URL_PATH);
        if (is_string($path) && $path !== '' && $path !== '/') {
            return rtrim($path, '/');
        }
    }

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return rtrim(dirname($script), '/');
}

/**
 * Root-relative URL to a route or asset under this app.
 * Pass `login`, `/login`, or `css/app.css`.
 *
 * By default, routes use `…/index.php/…` so they work when Apache does not apply
 * mod_rewrite / FallbackResource (common AllowOverride issue). Set APP_PRETTY_URLS=true
 * when the server maps `/path` to index.php and you want clean URLs.
 */
function url(string $path = ''): string
{
    $prefix = base_path();
    $path   = ltrim($path, '/');
    $pretty = filter_var($_ENV['APP_PRETTY_URLS'] ?? getenv('APP_PRETTY_URLS') ?: false, FILTER_VALIDATE_BOOLEAN);

    if ($path === '') {
        return $prefix !== '' ? $prefix . '/' : '/';
    }

    // Static files under public/ — never go through the front controller
    if (preg_match('#\.(css|js|ico|png|jpe?g|gif|svg|webp|woff2?|ttf|eot|map)$#i', $path)) {
        return ($prefix !== '' ? $prefix . '/' : '/') . $path;
    }

    if ($pretty) {
        return ($prefix !== '' ? $prefix . '/' : '/') . $path;
    }

    $fc = 'index.php';
    if ($prefix !== '') {
        return $prefix . '/' . $fc . '/' . $path;
    }

    return '/' . $fc . '/' . $path;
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
