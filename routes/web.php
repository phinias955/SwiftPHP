<?php

use App\Controllers\AuthController;
use App\Controllers\PaymentController;
use Core\Middleware\AuthMiddleware;
use Core\Middleware\RateLimitMiddleware;

// ── Public Routes ──────────────────────────────────────────────────────────

$router->get('/', fn($req, $res) => $res->view('home'));
// routes/web.php — add your first route


$router->get('/login',  [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login'], [
    [RateLimitMiddleware::class, 10, 60],   // 10 attempts per 60 s per IP
]);

$router->get('/register',  [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register'], [
    [RateLimitMiddleware::class, 5, 300],   // 5 attempts per 5 min per IP
]);

$router->get('/logout', [AuthController::class, 'logout']);

// ── Protected Routes ───────────────────────────────────────────────────────

$router->get('/dashboard',
    fn($req, $res) => $res->view('dashboard'),
    [AuthMiddleware::class]
);

$router->get('/pay',
    [PaymentController::class, 'showForm'],
    [AuthMiddleware::class]
);

$router->post('/pay/process',
    [PaymentController::class, 'process'],
    [AuthMiddleware::class, [RateLimitMiddleware::class, 30, 60]]
);

// ── Payment Callbacks (no auth — called by payment providers) ──────────────

$router->post('/callback/mpesa',   [PaymentController::class, 'callback']);
$router->post('/callback/tigo',    [PaymentController::class, 'callback']);
$router->post('/callback/airtel',  [PaymentController::class, 'callback']);
$router->post('/callback/halotel', [PaymentController::class, 'callback']);
$router->post('/callback/selcom',  [PaymentController::class, 'callback']);
$router->post('/callback/azampay', [PaymentController::class, 'callback']);
$router->post('/callback/crdb',    [PaymentController::class, 'callback']);
$router->post('/callback/nmb',     [PaymentController::class, 'callback']);
$router->post('/callback/stanbic', [PaymentController::class, 'callback']);
$router->post('/callback/dtb',     [PaymentController::class, 'callback']);
