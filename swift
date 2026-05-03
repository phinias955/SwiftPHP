#!/usr/bin/env php
<?php

/**
 * SwiftPHP CLI — Laravel-style entrypoint (no Composer required).
 *
 * Usage (from project root):
 *   php swift migrate
 *   php swift migrate:status
 *   php swift user:create "Full Name" email@example.com YourPassword123 --admin
 */

declare(strict_types=1);

$root = __DIR__;
if (!is_file($root . '/public/index.php')) {
    fwrite(STDERR, "swift must be run from the SwiftPHP project root (next to public/).\n");
    exit(1);
}

define('ROOT_PATH', $root);
define('APP_PATH', ROOT_PATH . '/app');
define('CORE_PATH', ROOT_PATH . '/core');
define('VIEW_PATH', APP_PATH . '/Views');
define('STORAGE_PATH', ROOT_PATH . '/storage');

if (is_file(ROOT_PATH . '/.env')) {
    foreach (file(ROOT_PATH . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
        putenv(trim($k) . '=' . trim($v, " \t\n\r\0\x0B\"'"));
    }
}

require_once ROOT_PATH . '/core/helpers.php';
require_once ROOT_PATH . '/core/Autoloader.php';
\Core\Autoloader::register();

use Core\Database\DB;
use Core\Auth\Auth;
use Core\Security\Security;

$args = array_slice($argv, 1);
$cmd  = $args[0] ?? 'help';

try {
    match ($cmd) {
        'migrate'        => cmdMigrate(),
        'migrate:status' => cmdMigrateStatus(),
        'user:create'    => cmdUserCreate(array_slice($args, 1)),
        'help', '--help', '-h' => cmdHelp(),
        default => (function () use ($cmd) {
            fwrite(STDERR, "Unknown command: {$cmd}\nRun: php swift help\n");
            exit(1);
        })(),
    };
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

function cmdHelp(): void
{
    echo <<<TXT
SwiftPHP CLI

  php swift migrate              Run pending SQL files in database/migrations/
  php swift migrate:status       List applied migrations
  php swift user:create <name> <email> <password> [--admin]
                                 Create a user (same rules as web registration)

Examples:

  php swift migrate
  php swift user:create "Jane Doe" jane@example.com SecurePass1

TXT;
}

function ensureMigrationsTable(): void
{
    $pdo = DB::connect();
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS migrations (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL,
            batch INT UNSIGNED NOT NULL,
            run_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY migrations_migration_unique (migration)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

function stripSqlLineComments(string $sql): string
{
    $lines = preg_split('/\R/', $sql) ?: [];
    $out   = [];
    foreach ($lines as $line) {
        if (preg_match('/^\s*--/', $line)) {
            continue;
        }
        $out[] = $line;
    }
    return implode("\n", $out);
}

function cmdMigrate(): void
{
    ensureMigrationsTable();

    $dir = ROOT_PATH . '/database/migrations';
    if (!is_dir($dir)) {
        echo "No database/migrations directory.\n";
        return;
    }

    $files = glob($dir . '/*.sql') ?: [];
    sort($files, SORT_STRING);

    $row   = DB::first('SELECT COALESCE(MAX(batch), 0) AS b FROM migrations');
    $batch = (int) ($row['b'] ?? 0) + 1;

    $applied = 0;
    foreach ($files as $path) {
        $name = basename($path);
        $exists = DB::first('SELECT id FROM migrations WHERE migration = ? LIMIT 1', [$name]);
        if ($exists) {
            continue;
        }

        $sql = stripSqlLineComments((string) file_get_contents($path));
        $sql = trim($sql);
        if ($sql === '') {
            continue;
        }

        $pdo = DB::connect();
        $pdo->setAttribute(\PDO::MYSQL_ATTR_MULTI_STATEMENTS, true);
        try {
            $pdo->exec($sql);
        } finally {
            $pdo->setAttribute(\PDO::MYSQL_ATTR_MULTI_STATEMENTS, false);
            DB::disconnect();
        }

        DB::execute('INSERT INTO migrations (migration, batch) VALUES (?, ?)', [$name, $batch]);
        echo "Migrated: {$name} (batch {$batch})\n";
        $applied++;
    }

    if ($applied === 0) {
        echo "Nothing to migrate.\n";
    }
}

function cmdMigrateStatus(): void
{
    try {
        ensureMigrationsTable();
    } catch (Throwable) {
        echo "Could not connect or create migrations table.\n";
        exit(1);
    }

    $rows = DB::query('SELECT migration, batch, run_at FROM migrations ORDER BY id ASC');
    if ($rows === []) {
        echo "No migrations recorded yet. Run: php swift migrate\n";
        return;
    }
    foreach ($rows as $r) {
        echo sprintf(
            "[%s] batch %s — %s\n",
            $r['run_at'],
            $r['batch'],
            $r['migration']
        );
    }
}

function cmdUserCreate(array $args): void
{
    $admin = false;
    $rest  = [];
    foreach ($args as $a) {
        if ($a === '--admin') {
            $admin = true;
            continue;
        }
        $rest[] = $a;
    }

    if (count($rest) < 3) {
        fwrite(STDERR, "Usage: php swift user:create <name> <email> <password> [--admin]\n");
        exit(1);
    }

    [$name, $email, $password] = $rest;

    if (strlen($name) < 2) {
        fwrite(STDERR, "Name must be at least 2 characters.\n");
        exit(1);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fwrite(STDERR, "Invalid email.\n");
        exit(1);
    }

    $pwErrors = Security::validatePassword($password);
    if ($pwErrors !== []) {
        fwrite(STDERR, implode("\n", $pwErrors) . "\n");
        exit(1);
    }

    if (!Auth::register([
        'name'     => $name,
        'email'    => $email,
        'password' => $password,
    ])) {
        fwrite(STDERR, "Email already registered.\n");
        exit(1);
    }

    if ($admin) {
        DB::execute('UPDATE users SET role = ? WHERE email = ?', ['admin', $email]);
    }

    echo "User created: {$email}" . ($admin ? ' (admin)' : '') . "\n";
}
