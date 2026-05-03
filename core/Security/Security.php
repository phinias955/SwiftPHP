<?php

namespace Core\Security;

/**
 * SwiftPHP Security Layer
 * Covers: CSRF, XSS, SQL Injection, Rate Limiting,
 *         Secure Headers, Input Sanitization, Brute Force Protection
 */
class Security
{
    // ══════════════════════════════════════════════════════════════════════════
    //  SECURE HTTP HEADERS
    // ══════════════════════════════════════════════════════════════════════════

    public static function setSecureHeaders(): void
    {
        // Prevent clickjacking
        header('X-Frame-Options: DENY');

        // Prevent MIME sniffing
        header('X-Content-Type-Options: nosniff');

        // XSS Protection (legacy browsers)
        header('X-XSS-Protection: 1; mode=block');

        // Referrer policy
        header('Referrer-Policy: strict-origin-when-cross-origin');

        // Content Security Policy
        header("Content-Security-Policy: default-src 'self'; " .
               "script-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
               "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.gstatic.com; " .
               "font-src 'self' https://fonts.gstatic.com; " .
               "img-src 'self' data: https:; " .
               "connect-src 'self'; " .
               "frame-ancestors 'none';");

        // HSTS (only on HTTPS)
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
        }

        // Permissions policy — disable sensitive browser features
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');

        // Remove server fingerprint
        header_remove('X-Powered-By');
        header_remove('Server');
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  CSRF PROTECTION
    // ══════════════════════════════════════════════════════════════════════════

    public static function csrfToken(): string
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verifyCsrf(): bool
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $token   = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $session = $_SESSION['_csrf'] ?? '';
        return hash_equals($session, $token);
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::csrfToken() . '">';
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  XSS PROTECTION — Output Encoding
    // ══════════════════════════════════════════════════════════════════════════

    public static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public static function clean(string $value): string
    {
        // Strip tags & encode
        $value = strip_tags($value);
        $value = htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim($value);
    }

    public static function cleanArray(array $data): array
    {
        return array_map(fn($v) => is_string($v) ? self::clean($v) : $v, $data);
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  SQL INJECTION — Input Validation Helpers
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * Validate that a column/table name is safe (whitelist approach).
     * NEVER put user input directly in SQL — always use parameterized queries.
     */
    public static function safeColumnName(string $column, array $allowed): string
    {
        if (!in_array($column, $allowed, true)) {
            throw new \InvalidArgumentException("Invalid column: $column");
        }
        return $column;
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  RATE LIMITING (File-based, no Redis needed)
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * @param string $key      Unique identifier (e.g., 'login_' . $ip)
     * @param int    $max      Max attempts allowed
     * @param int    $window   Time window in seconds
     */
    public static function rateLimit(string $key, int $max = 5, int $window = 60): bool
    {
        $dir  = STORAGE_PATH . '/cache/rate_limits/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $file = $dir . md5($key) . '.json';
        $now  = time();

        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            // Clean old hits outside the window
            $data['hits'] = array_filter($data['hits'], fn($t) => ($now - $t) < $window);
        } else {
            $data = ['hits' => []];
        }

        if (count($data['hits']) >= $max) {
            return false; // Rate limit exceeded
        }

        $data['hits'][] = $now;
        file_put_contents($file, json_encode($data), LOCK_EX);
        return true;
    }

    public static function rateLimitRemaining(string $key, int $max = 5, int $window = 60): int
    {
        $file = STORAGE_PATH . '/cache/rate_limits/' . md5($key) . '.json';
        if (!file_exists($file)) return $max;
        $data = json_decode(file_get_contents($file), true);
        $now  = time();
        $hits = array_filter($data['hits'] ?? [], fn($t) => ($now - $t) < $window);
        return max(0, $max - count($hits));
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  BRUTE FORCE PROTECTION — Account lockout
    // ══════════════════════════════════════════════════════════════════════════

    public static function recordFailedLogin(string $email): void
    {
        $ip  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        self::rateLimit('login_email_' . $email, 10, 900); // 10 per 15min per email
        self::rateLimit('login_ip_'    . $ip,    20, 900); // 20 per 15min per IP
    }

    public static function isLoginBlocked(string $email): bool
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return !self::rateLimit('login_email_' . $email, 10, 900)
            || !self::rateLimit('login_ip_' . $ip, 20, 900);
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  INPUT VALIDATION
    // ══════════════════════════════════════════════════════════════════════════

    public static function validateEmail(string $email): bool
    {
        return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    public static function validatePhone(string $phone): bool
    {
        // Tanzania phone: 07XXXXXXXX or +2557XXXXXXXX
        return (bool) preg_match('/^(\+?255|0)[67]\d{8}$/', preg_replace('/\s+/', '', $phone));
    }

    public static function validateAmount(mixed $amount, float $min = 100, float $max = 10_000_000): bool
    {
        if (!is_numeric($amount)) return false;
        $amount = (float) $amount;
        return $amount >= $min && $amount <= $max;
    }

    public static function validatePassword(string $password): array
    {
        $errors = [];
        if (strlen($password) < 8)          $errors[] = 'Password must be at least 8 characters.';
        if (!preg_match('/[A-Z]/', $password)) $errors[] = 'Must contain an uppercase letter.';
        if (!preg_match('/[a-z]/', $password)) $errors[] = 'Must contain a lowercase letter.';
        if (!preg_match('/\d/', $password))    $errors[] = 'Must contain a number.';
        return $errors;
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  FILE UPLOAD SECURITY
    // ══════════════════════════════════════════════════════════════════════════

    public static function validateUpload(array $file, array $allowedTypes = ['image/jpeg','image/png','image/gif'], int $maxBytes = 2_097_152): array
    {
        $errors = [];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Upload error code: ' . $file['error'];
            return $errors;
        }

        // Check real MIME type (not spoofable)
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);

        if (!in_array($mime, $allowedTypes, true)) {
            $errors[] = "File type not allowed: $mime";
        }

        if ($file['size'] > $maxBytes) {
            $errors[] = 'File too large. Max ' . ($maxBytes / 1024 / 1024) . 'MB.';
        }

        // Block PHP/executable extensions
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $blocked = ['php','php3','php4','php5','phtml','phar','exe','sh','py','rb','pl'];
        if (in_array($ext, $blocked, true)) {
            $errors[] = "Blocked file extension: .$ext";
        }

        return $errors;
    }

    public static function safeUploadName(string $original): string
    {
        $ext  = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        return bin2hex(random_bytes(16)) . '.' . $ext;
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  ENCRYPTION — Symmetric AES-256-GCM
    // ══════════════════════════════════════════════════════════════════════════

    public static function encrypt(string $data, string $key): string
    {
        $iv         = random_bytes(12);
        $tag        = '';
        $ciphertext = openssl_encrypt($data, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return base64_encode($iv . $tag . $ciphertext);
    }

    public static function decrypt(string $encoded, string $key): ?string
    {
        $raw        = base64_decode($encoded);
        $iv         = substr($raw, 0, 12);
        $tag        = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $result     = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return $result === false ? null : $result;
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  SECURE SESSION CONFIGURATION
    // ══════════════════════════════════════════════════════════════════════════

    public static function secureSession(): void
    {
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure',   isset($_SERVER['HTTPS']) ? '1' : '0');
        ini_set('session.cookie_samesite', 'Strict');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime',  '3600');
        ini_set('session.cookie_lifetime', '0'); // expire on browser close

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Regenerate session ID to prevent fixation
        if (empty($_SESSION['_started'])) {
            session_regenerate_id(true);
            $_SESSION['_started'] = true;
        }
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  HONEYPOT — Bot protection for forms
    // ══════════════════════════════════════════════════════════════════════════

    public static function honeypotField(): string
    {
        return '<input type="text" name="website" style="display:none;position:absolute;left:-9999px;" tabindex="-1" autocomplete="off">';
    }

    public static function isBot(): bool
    {
        return !empty($_POST['website']); // Bots fill hidden fields
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  SECURITY LOGGING
    // ══════════════════════════════════════════════════════════════════════════

    public static function log(string $event, array $context = []): void
    {
        $dir  = STORAGE_PATH . '/logs/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $entry = json_encode([
            'time'    => date('Y-m-d H:i:s'),
            'event'   => $event,
            'ip'      => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'ua'      => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'context' => $context,
        ]);

        file_put_contents(
            $dir . 'security_' . date('Y-m-d') . '.log',
            $entry . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }
}
