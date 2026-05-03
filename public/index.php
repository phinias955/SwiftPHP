<?php

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CORE_PATH', ROOT_PATH . '/core');
define('VIEW_PATH', APP_PATH . '/Views');
define('STORAGE_PATH', ROOT_PATH . '/storage');

// Load .env if present (before helpers so env() calls resolve correctly)
if (file_exists(ROOT_PATH . '/.env')) {
    foreach (file(ROOT_PATH . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
        putenv(trim($k) . '=' . trim($v, " \t\n\r\0\x0B\"'"));
    }
}

require_once ROOT_PATH . '/core/helpers.php';
require_once ROOT_PATH . '/core/Autoloader.php';

use Core\Autoloader;
use Core\Router\Router;
use Core\Http\Request;
use Core\Http\Response;
use Core\Security\Security;

// Autoload classes
Autoloader::register();

// ── Security bootstrap ────────────────────────────────────────────────────
Security::secureSession();   // Secure session config + session fixation guard
Security::setSecureHeaders(); // CSP, HSTS, X-Frame-Options, etc.

// Load environment config
$config = require ROOT_PATH . '/config/app.php';

// Boot the app
$request  = new Request();
$response = new Response();
$router   = new Router($request, $response);

// Load routes
require ROOT_PATH . '/routes/web.php';

// Dispatch
$router->dispatch();
