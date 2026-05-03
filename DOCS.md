# SwiftPHP — Full Reference Documentation

> PHP 8.1+ · Built for Tanzania 🇹🇿 · This document matches the current framework behaviour (URLs, routing, helpers).

---

## Table of Contents

1. [Requirements & Installation](#1-requirements--installation)
2. [Configuration](#2-configuration)
3. [Directory Structure](#3-directory-structure)
4. [Routing](#4-routing)
5. [Controllers](#5-controllers)
6. [Views & Layouts](#6-views--layouts)
7. [Models & Database](#7-models--database)
8. [Authentication](#8-authentication)
9. [Security](#9-security)
10. [Middleware](#10-middleware)
11. [Payment Gateways](#11-payment-gateways)
12. [Request & Response](#12-request--response)
13. [Helper Functions](#13-helper-functions)
14. [Error Handling](#14-error-handling)
15. [Production Checklist](#15-production-checklist)
16. [URLs, Base Path & Apache](#16-urls-base-path--apache)
17. [CLI (`swift`) — migrations & users](#17-cli-swift--migrations--users)

---

## 1. Requirements & Installation

### Server Requirements

| Requirement | Minimum |
|-------------|---------|
| PHP | 8.1 |
| Extensions | `pdo_mysql`, `openssl`, `curl`, `fileinfo`, `mbstring` |
| Web server | Apache (mod_rewrite) or Nginx |
| Database | MySQL 5.7+ or MariaDB 10.3+ |

### Installation

**Step 1 — Set the web root**

Point your virtual host document root to the `public/` directory.

Apache example (`httpd-vhosts.conf`):
```apacheconf
<VirtualHost *:80>
    ServerName myapp.test
    DocumentRoot "C:/xampp/htdocs/SwiftPHP/public"
    <Directory "C:/xampp/htdocs/SwiftPHP/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

`AllowOverride All` (or at least `FileInfo`) is required so `public/.htaccess` can set `FallbackResource` / rewrite rules. Without it, keep **`APP_PRETTY_URLS=false`** and rely on `index.php/...` URLs (see [§16](#16-urls-base-path--apache)).

Nginx example:
```nginx
server {
    listen 80;
    server_name myapp.test;
    root /var/www/SwiftPHP/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

**Step 2 — Create the database**

Either import the bundled SQL (creates `swiftphp_db` unless you edit the file — keep `DB_DATABASE` in `.env` aligned):

```bash
mysql -u root -p < database.sql
```

Or create an **empty** database matching `DB_DATABASE`, configure `.env`, then run migrations from the project root (see [§17](#17-cli-swift--migrations--users)):

```bash
php swift migrate
```

**Step 3 — Configure the environment**

```bash
cp .env.example .env
```

Edit `.env` with your database credentials and API keys (see [Configuration](#2-configuration)).

**Step 4 — Verify**

Visit `http://localhost` (or your configured domain). You should see the SwiftPHP home page.

### Subdirectories (e.g. `http://localhost/SwiftPHP/public/`)

If the app is **not** the document root (common on shared hosts or default Apache `htdocs`), set `APP_URL` in `.env` to the **full public URL**, including the path:

```ini
APP_URL=http://localhost/SwiftPHP/public/
```

Use **`url()` in views** for every link, form `action`, and client-side fetch URL so routes include the correct prefix. See [§16 URLs, Base Path & Apache](#16-urls-base-path--apache) for how `url()`, `APP_PRETTY_URLS`, and Apache interact.

---

## 2. Configuration

### 2.1 Environment File (.env)

The recommended way to store credentials. Never commit `.env` to version control — it is already listed in `.gitignore`.

```ini
APP_NAME="My App"
APP_ENV=development        # development | production
APP_DEBUG=true             # set false in production

# Full site URL (include path if the app lives in a subdirectory)
APP_URL=http://localhost/SwiftPHP/public/

# false (default) = links like …/public/index.php/login (no mod_rewrite required)
# true = links like …/public/login (requires Apache/Nginx to route those to index.php)
APP_PRETTY_URLS=false

# Optional: only if SCRIPT_NAME is wrong and auto-detection fails
# APP_BASE_PATH=/SwiftPHP/public

DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=swiftphp_db
DB_USERNAME=root
DB_PASSWORD=

# Payment gateway keys — see Section 11
MPESA_API_KEY=
SELCOM_API_KEY=
# ...
```

Read any `.env` value anywhere in your code with the `env()` helper:

```php
$key = env('MPESA_API_KEY');
$debug = env('APP_DEBUG', false); // second arg is the default
```

### 2.2 config/app.php

Values are read from `$_ENV` (populated from `.env` in `public/index.php` before config is loaded):

```php
return [
    'name'     => $_ENV['APP_NAME']     ?? 'SwiftPHP App',
    'env'      => $_ENV['APP_ENV']      ?? 'production',
    'debug'    => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url'      => $_ENV['APP_URL']      ?? 'http://localhost',
    'key'      => $_ENV['APP_KEY']      ?? '',
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Africa/Dar_es_Salaam',
    'locale'   => $_ENV['APP_LOCALE']   ?? 'en',
];
```

In application code, prefer the global `env('KEY', $default)` helper (see [§13](#13-helper-functions)) for optional reads.

### 2.3 config/database.php

```php
return [
    'host'     => $_ENV['DB_HOST']     ?? 'localhost',
    'port'     => $_ENV['DB_PORT']     ?? '3306',
    'database' => $_ENV['DB_DATABASE'] ?? '',
    'username' => $_ENV['DB_USERNAME'] ?? '',
    'password' => $_ENV['DB_PASSWORD'] ?? '',
    'charset'  => $_ENV['DB_CHARSET']  ?? 'utf8mb4',
];
```

### 2.4 config/payment.php

Contains API keys for all 10 payment gateways. See [Payment Gateways](#11-payment-gateways) for the full list of keys required per provider.

### 2.5 Global Constants

These constants are defined in `public/index.php` and available everywhere:

| Constant | Value |
|----------|-------|
| `ROOT_PATH` | Absolute path to project root |
| `APP_PATH` | `ROOT_PATH/app` |
| `CORE_PATH` | `ROOT_PATH/core` |
| `VIEW_PATH` | `ROOT_PATH/app/Views` |
| `STORAGE_PATH` | `ROOT_PATH/storage` |

---

## 3. Directory Structure

```
SwiftPHP/
├── app/                        ← Your application code
│   ├── Controllers/            ← Request handlers
│   ├── Models/                 ← Database models
│   └── Views/                  ← PHP templates
│       ├── layouts/main.php    ← Master layout (wraps every view)
│       ├── auth/               ← login.php, register.php
│       ├── payment/            ← form.php
│       ├── errors/             ← 404.php, etc.
│       ├── home.php
│       └── dashboard.php
│
├── core/                       ← Framework internals (do not edit)
│   ├── Autoloader.php          ← PSR-4 class loader
│   ├── helpers.php             ← Global functions
│   ├── Auth/Auth.php           ← Authentication
│   ├── Database/DB.php         ← PDO wrapper
│   ├── Database/Model.php      ← Base ORM model
│   ├── Http/Controller.php     ← Base controller
│   ├── Http/Request.php        ← Incoming request
│   ├── Http/Response.php       ← Outgoing response
│   ├── Middleware/             ← Auth, CSRF, RateLimit
│   ├── Payment/                ← All gateway classes
│   ├── Router/Router.php       ← URL dispatcher
│   └── Security/Security.php  ← 9-layer security class
│
├── config/                     ← Configuration files
│   ├── app.php
│   ├── database.php
│   └── payment.php
│
├── routes/
│   └── web.php                 ← All application routes
│
├── swift                       ← CLI entrypoint (php swift …)
├── database/
│   └── migrations/             ← SQL migration files (*.sql)
│
├── public/                     ← Web root (point server here)
│   ├── index.php               ← Bootstrap entry point
│   ├── .htaccess               ← FallbackResource + mod_rewrite fallback
│   ├── css/app.css
│   └── js/app.js
│
├── storage/
│   ├── logs/                   ← Security & payment logs
│   └── cache/rate_limits/      ← Rate limiter state files
│
├── database.sql                ← Schema (users, transactions, sessions)
├── .env                        ← Your secrets (not in git)
├── .env.example                ← Template to copy
└── .gitignore
```

### PSR-4 Namespace Map

| Namespace | Directory |
|-----------|-----------|
| `Core\` | `core/` |
| `App\` | `app/` |

Example: class `App\Controllers\OrderController` must live at `app/Controllers/OrderController.php`.

---

## 4. Routing

All routes are registered in `routes/web.php`. The router instance `$router` is injected automatically.

Routes are defined as **logical paths** (e.g. `/login`, `/pay/process`). They never include `index.php` in the route definition. The `Request` object normalizes the incoming HTTP URI (including subdirectory and front-controller prefixes) before matching — see [§16](#16-urls-base-path--apache).

### 4.1 Basic Routes

```php
// GET route
$router->get('/about', fn($req, $res) => $res->view('about'));

// POST route
$router->post('/contact', [ContactController::class, 'send']);

// PUT and DELETE
$router->put('/users/{id}',    [UserController::class, 'update']);
$router->delete('/users/{id}', [UserController::class, 'destroy']);
```

### 4.2 Route Parameters

Use `{name}` placeholders in the path. Access them with `$request->param('name')`.

```php
// routes/web.php
$router->get('/users/{id}',         [UserController::class, 'show']);
$router->get('/posts/{slug}/edit',  [PostController::class, 'edit']);
```

```php
// app/Controllers/UserController.php
public function show(): void
{
    $id   = $this->request->param('id');
    $user = User::find((int) $id);

    if (!$user) {
        $this->abort(404, 'User not found.');
    }

    $this->view('users/show', compact('user'));
}
```

### 4.3 Middleware on Routes

Pass middleware class names as the third argument. They run in order before the handler.

```php
use Core\Middleware\AuthMiddleware;
use Core\Middleware\RateLimitMiddleware;

// Single middleware
$router->get('/dashboard', [DashboardController::class, 'index'], [
    AuthMiddleware::class,
]);

// Multiple middleware
$router->post('/pay/process', [PaymentController::class, 'process'], [
    AuthMiddleware::class,
    [RateLimitMiddleware::class, 30, 60],  // 30 requests per 60 seconds
]);
```

> **Note:** Pass `[ClassName, ...constructorArgs]` as an array to configure middleware with custom parameters. See [Middleware](#10-middleware) for details.

### 4.4 Closure Routes

```php
$router->get('/', fn($req, $res) => $res->view('home'));

$router->get('/ping', fn($req, $res) => $res->json(['status' => 'ok']));
```

### 4.5 Full Routes Example

```php
// routes/web.php

use App\Controllers\AuthController;
use App\Controllers\PostController;
use Core\Middleware\AuthMiddleware;
use Core\Middleware\RateLimitMiddleware;

// Public
$router->get('/',         fn($req, $res) => $res->view('home'));
$router->get('/about',    fn($req, $res) => $res->view('about'));

// Auth
$router->get('/login',    [AuthController::class, 'showLogin']);
$router->post('/login',   [AuthController::class, 'login'],    [[RateLimitMiddleware::class, 10, 60]]);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register',[AuthController::class, 'register'], [[RateLimitMiddleware::class, 5, 300]]);
$router->get('/logout',   [AuthController::class, 'logout']);

// Protected
$router->get('/posts',          [PostController::class, 'index'],   [AuthMiddleware::class]);
$router->get('/posts/create',   [PostController::class, 'create'],  [AuthMiddleware::class]);
$router->post('/posts',         [PostController::class, 'store'],   [AuthMiddleware::class]);
$router->get('/posts/{id}',     [PostController::class, 'show'],    [AuthMiddleware::class]);
$router->get('/posts/{id}/edit',[PostController::class, 'edit'],    [AuthMiddleware::class]);
$router->put('/posts/{id}',     [PostController::class, 'update'],  [AuthMiddleware::class]);
$router->delete('/posts/{id}',  [PostController::class, 'destroy'], [AuthMiddleware::class]);
```

---

## 5. Controllers

Controllers live in `app/Controllers/` and must extend `Core\Http\Controller`.

### 5.1 Creating a Controller

```php
<?php

namespace App\Controllers;

use Core\Http\Controller;
use App\Models\Product;
use Core\Security\Security;

class ProductController extends Controller
{
    public function index(): void
    {
        $products = Product::all();
        $this->view('products/index', compact('products'));
    }

    public function show(): void
    {
        $id      = $this->request->param('id');
        $product = Product::find((int) $id);

        if (!$product) {
            $this->abort(404, 'Product not found.');
        }

        $this->view('products/show', compact('product'));
    }

    public function store(): void
    {
        $errors = $this->validate([
            'name'        => 'required|min:2|max:120',
            'price'       => 'required|numeric',
            'description' => 'required|max:1000',
        ]);

        if (!empty($errors)) {
            $this->view('products/create', compact('errors'));
            return;
        }

        Product::create([
            'name'        => $this->request->post('name'),
            'price'       => (float) $this->request->post('price'),
            'description' => $this->request->post('description'),
            'user_id'     => $this->auth()['id'],
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        flash('success', 'Product created successfully.');
        $this->redirect('/products');
    }

    public function destroy(): void
    {
        $id = $this->request->param('id');
        Product::delete((int) $id);
        $this->json(['deleted' => true]);
    }
}
```

### 5.2 Controller Methods Reference

All methods below are available in every controller via `$this`:

| Method | Description |
|--------|-------------|
| `$this->view(string $template, array $data = [])` | Render a view wrapped in the layout |
| `$this->json(mixed $data, int $status = 200)` | Send a JSON response and exit |
| `$this->redirect(string $url)` | HTTP redirect and exit. Same-host paths starting with `/` (but not `//`) are rewritten with `url()` so subdirectories and `index.php` routing work. |
| `$this->validate(array $rules)` | Validate request input, returns `$errors` array |
| `$this->auth()` | Returns the currently logged-in user array or `null` |
| `$this->abort(int $code, string $message)` | Send error response and exit |
| `$this->request` | The `Request` object |
| `$this->response` | The `Response` object |

### 5.3 Returning JSON (API responses)

```php
public function apiIndex(): void
{
    $data = Product::all();
    $this->json(['data' => $data, 'count' => count($data)]);
}

// With custom status code
public function apiStore(): void
{
    // ... create logic ...
    $this->json(['message' => 'Created', 'id' => $newId], 201);
}
```

### 5.4 Validation Rules

Pass a rules array to `$this->validate()`. Rules are separated by `|`.

| Rule | Example | Description |
|------|---------|-------------|
| `required` | `'required'` | Field must be present and non-empty |
| `min:N` | `'min:3'` | Minimum string length |
| `max:N` | `'max:255'` | Maximum string length |
| `email` | `'email'` | Must be a valid email address |
| `numeric` | `'numeric'` | Must be a number |

```php
$errors = $this->validate([
    'name'     => 'required|min:2|max:100',
    'email'    => 'required|email|max:180',
    'password' => 'required|min:8|max:72',
    'amount'   => 'required|numeric',
]);

if (!empty($errors)) {
    $this->view('form', compact('errors'));
    return;
}
```

Errors are keyed by field name, each containing an array of messages:

```php
// $errors structure
[
    'email'    => ['email must be a valid email.'],
    'password' => ['password must be at least 8 characters.'],
]
```

---

## 6. Views & Layouts

### 6.1 Creating a View

Views live in `app/Views/`. Create a `.php` file in the relevant subfolder.

```php
// app/Views/products/index.php

<?php $title = 'Products'; ?>

<div class="container">
    <h1>All Products</h1>

    <?php foreach ($products as $product): ?>
        <div class="card">
            <h3><?= e($product['name']) ?></h3>
            <p><?= tzs((float) $product['price']) ?></p>
            <a href="<?= e(url('products/' . $product['id'])) ?>">View</a>
        </div>
    <?php endforeach; ?>
</div>
```

> **Always use `e()` when outputting any user-supplied data** to prevent XSS. **Use `url()` for every internal link and form action** so the app works in a subdirectory and with or without URL rewriting. See [§13](#13-helper-functions) and [§16](#16-urls-base-path--apache).

### 6.2 The Master Layout

Every view is automatically wrapped by `app/Views/layouts/main.php`. Your view's HTML is injected where `<?= $content ?>` appears in the layout.

To set the browser `<title>`, define `$title` at the top of your view:

```php
<?php $title = 'My Page Title'; ?>
```

### 6.3 Passing Data to Views

Data is passed as the second argument to `$this->view()`. Each key becomes a variable inside the view.

```php
// Controller
$this->view('orders/show', [
    'order'    => $order,
    'products' => $products,
    'total'    => 45000.00,
]);
```

```php
// View: app/Views/orders/show.php
<h1>Order #<?= e($order['id']) ?></h1>
<p>Total: <?= tzs($total) ?></p>
```

### 6.4 Flash Messages

Set a flash message in a controller (survives one redirect):

```php
flash('success', 'Your order has been placed!');
$this->redirect('/orders');   // same-host paths are passed through url() automatically
```

Read it in the view (or the layout reads it automatically):

```php
<?php if ($msg = flash('success')): ?>
    <div class="alert alert-success"><?= e($msg) ?></div>
<?php endif; ?>
```

Flash message types used by the layout: `success`, `error`.

### 6.5 Forms — CSRF Protection

Every HTML form that submits via POST must include the CSRF token. Omitting it will result in a `403` response.

```php
<form method="POST" action="<?= e(url('products')) ?>">
    <?= csrf_field() ?>
    <!-- your fields -->
    <button type="submit">Save</button>
</form>
```

### 6.6 Repopulating Form Fields After Validation Error

```php
<input type="text" name="name" value="<?= old('name') ?>">
<input type="email" name="email" value="<?= old('email') ?>">
```

### 6.7 Displaying Validation Errors

```php
<?php foreach ($errors['email'] ?? [] as $err): ?>
    <p class="field-error"><?= e($err) ?></p>
<?php endforeach; ?>
```

---

## 7. Models & Database

### 7.1 Creating a Model

Models live in `app/Models/` and extend `Core\Database\Model`.

```php
<?php

namespace App\Models;

use Core\Database\Model;
use Core\Database\DB;

class Product extends Model
{
    protected static string $table = 'products';

    // Custom query methods
    public static function byCategory(int $categoryId): array
    {
        return DB::query(
            "SELECT * FROM products WHERE category_id = ? ORDER BY name",
            [$categoryId]
        );
    }

    public static function search(string $term): array
    {
        return DB::query(
            "SELECT * FROM products WHERE name LIKE ?",
            ['%' . $term . '%']
        );
    }
}
```

### 7.2 Model Methods Reference

All models inherit these static methods from `Core\Database\Model`:

```php
// Fetch all rows
Product::all();                             // array

// Fetch by primary key
Product::find(5);                           // array|null

// Fetch rows matching a column value
Product::where('status', 'active');        // array

// Fetch first row matching a column value
Product::firstWhere('slug', 'my-product'); // array|null

// Count all rows
Product::count();                           // int

// Insert a new row — returns the new ID as string
$id = Product::create([
    'name'       => 'Laptop',
    'price'      => 850000,
    'created_at' => date('Y-m-d H:i:s'),
]);

// Update by primary key
Product::update(5, ['price' => 900000]);   // bool

// Delete by primary key
Product::delete(5);                         // bool
```

### 7.3 Raw Database Queries

Use `Core\Database\DB` when you need full SQL control.

```php
use Core\Database\DB;

// Returns array of rows
$users = DB::query(
    "SELECT * FROM users WHERE role = ? AND created_at > ?",
    ['admin', '2024-01-01']
);

// Returns first matching row or null
$user = DB::first(
    "SELECT * FROM users WHERE email = ? LIMIT 1",
    [$email]
);

// Insert / Update / Delete — returns bool
DB::execute(
    "UPDATE orders SET status = ? WHERE id = ?",
    ['completed', $orderId]
);

// Get the ID of the last inserted row
$newId = DB::lastInsertId();
```

### 7.4 Transactions

```php
use Core\Database\DB;

DB::beginTransaction();

try {
    DB::execute("UPDATE accounts SET balance = balance - ? WHERE id = ?", [5000, $senderId]);
    DB::execute("UPDATE accounts SET balance = balance + ? WHERE id = ?", [5000, $receiverId]);
    DB::commit();
} catch (\PDOException $e) {
    DB::rollback();
    // handle error
}
```

### 7.5 Database schema & migrations

SwiftPHP does not ship Composer or Laravel’s `artisan`. Instead you use the **`swift`** CLI (plain PHP) and SQL files under `database/migrations/`.

**1. Create an empty database** in MySQL/MariaDB whose name matches `DB_DATABASE` in `.env` (and set `DB_USERNAME` / `DB_PASSWORD`).

**2. Apply migrations** from the project root:

```bash
php swift migrate
php swift migrate:status
```

- `migrate` runs every `*.sql` file in `database/migrations/` **in ascending filename order**, skipping files already recorded in the `migrations` table (same idea as Laravel’s `migrations` table).
- Add a new file such as `2025_02_01_000001_add_column_to_users.sql` for future changes; run `php swift migrate` again to apply only pending files.

**3. Alternative — one-shot import:** you can still run the bundled `database.sql` in the MySQL client (`CREATE DATABASE` + `USE` + tables). If you do that, you do **not** need `php swift migrate` unless you later add migration files and want them tracked (in that case create the `migrations` table manually or run migrate once after aligning state).

The canonical table definitions for a fresh install live in `database/migrations/2025_01_01_000001_create_app_tables.sql` (users, transactions, sessions). See also [§17 CLI (`swift`)](#17-cli-swift--migrations--users) for the full command list.

---

## 8. Authentication

Authentication is handled by `Core\Auth\Auth`. Sessions are secured automatically at boot.

### 8.1 Creating users

You can create accounts in three ways:

| Method | When to use |
|--------|-------------|
| **Web registration** | Visitors use `/register` (POST). Same validation as below. |
| **CLI** | Servers, CI, or local dev: `php swift user:create …` ([§17](#17-cli-swift--migrations--users)). |
| **From code** | Seeders, tests, or admin tools: `Auth::register([...])` (see below). |

**Password rules** (web + CLI): minimum 8 characters, at least one uppercase letter, one lowercase letter, and one digit (`Security::validatePassword()`).

**Admin role:** the web form registers `role = user` by default. From the CLI, append `--admin` to make the first operator account. In code, insert then `UPDATE users SET role = 'admin' WHERE email = ?` or extend your own seeder.

### 8.2 Registering a user in PHP

```php
use Core\Auth\Auth;

$success = Auth::register([
    'name'     => 'Amina Juma',
    'email'    => 'amina@example.com',
    'password' => 'SecurePass1',   // plain text — hashed automatically
]);

if ($success) {
    // user was created
} else {
    // email already in use
}
```

Passwords are hashed with `PASSWORD_BCRYPT`. Plain text is never stored.

### 8.3 Logging In

```php
$loggedIn = Auth::attempt('amina@example.com', 'SecurePass1');

if ($loggedIn) {
    $this->redirect('/dashboard');
} else {
    Security::recordFailedLogin($email); // increments brute-force counter
    $this->view('auth/login', ['error' => 'Invalid email or password.']);
}
```

### 8.4 Checking Authentication

```php
Auth::check();  // bool — true if user is logged in

Auth::user();   // array|null — full user row (without password)
// e.g. ['id' => 1, 'name' => 'Amina', 'email' => 'amina@...', 'role' => 'user']

Auth::id();     // int|null — shortcut for Auth::user()['id']
```

### 8.5 Protecting Routes

Add `AuthMiddleware::class` to any route. Unauthenticated visitors are redirected to `/login`.

```php
// routes/web.php
$router->get('/dashboard', [DashboardController::class, 'index'], [
    AuthMiddleware::class,
]);
```

Or check inside a controller manually:

```php
if (!Auth::check()) {
    $this->redirect('/login');
    return;
}
```

### 8.6 Logging Out

```php
Auth::logout(); // destroys session, clears all auth data
$this->redirect('/login');
```

### 8.7 Password Reset Tokens

```php
// Generate a token (store / email it to the user)
$token = Auth::generateResetToken('amina@example.com');
// $token is null if email not found

// Validate the token and set new password
$ok = Auth::resetPassword($token, 'NewSecurePass1');
// Token expires after 1 hour automatically
```

### 8.8 Brute-Force Protection

```php
use Core\Security\Security;

// Call at the start of login() to block after 10 failures in 15 minutes
if (Security::isLoginBlocked($email)) {
    $this->view('auth/login', ['error' => 'Too many attempts. Try again in 15 minutes.']);
    return;
}

// Call on every failed login attempt
Security::recordFailedLogin($email);
```

---

## 9. Security

All security features are in `Core\Security\Security` and are applied automatically at boot via `public/index.php`. You can also call them explicitly.

### 9.1 Secure Headers

Applied automatically on every request by `Security::setSecureHeaders()`:

| Header | Value |
|--------|-------|
| `Content-Security-Policy` | Restricts scripts, styles, fonts, images to trusted sources |
| `X-Frame-Options` | `DENY` — prevents clickjacking |
| `X-Content-Type-Options` | `nosniff` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Strict-Transport-Security` | Set on HTTPS — forces HTTPS for 1 year |
| `Permissions-Policy` | Disables camera, microphone, geolocation |
| `X-Powered-By` | Removed (server fingerprint hidden) |

### 9.2 CSRF Protection

Every POST/PUT/DELETE request is verified automatically by `CsrfMiddleware`. You only need to include the token in forms:

```php
// In any form
<form method="POST" action="/submit">
    <?= csrf_field() ?>
    ...
</form>

// In JavaScript fetch/AJAX
const form = new FormData();
form.append('_csrf', '<?= csrf_token() ?>');
fetch('/api/endpoint', { method: 'POST', body: form });
```

Payment provider callback endpoints are **automatically excluded** from CSRF checks (they cannot carry tokens). Callback authenticity is verified by signature instead — see [Payment Gateways](#11-payment-gateways).

### 9.3 XSS Prevention

Use `e()` (or `Security::e()`) every time you echo user data into HTML:

```php
// CORRECT — safe
<p><?= e($user['name']) ?></p>
<input value="<?= e($product['title']) ?>">

// WRONG — vulnerable
<p><?= $user['name'] ?></p>
```

To sanitize an entire array of input (e.g. from a form):

```php
$clean = Security::cleanArray($_POST);
```

### 9.4 SQL Injection

All database calls in the framework use PDO prepared statements. You must do the same in custom queries:

```php
// CORRECT — parameterized
DB::query("SELECT * FROM orders WHERE user_id = ?", [$userId]);

// WRONG — vulnerable
DB::query("SELECT * FROM orders WHERE user_id = $userId");
```

### 9.5 Rate Limiting

`Security::rateLimit()` uses file-based sliding-window counters (no Redis needed).

```php
// Returns true if allowed, false if limit exceeded
$allowed = Security::rateLimit('login_' . $ip, max: 10, window: 60);

// Check remaining attempts
$remaining = Security::rateLimitRemaining('login_' . $ip, max: 10, window: 60);
```

For login endpoints, use the pre-built brute-force helpers:

```php
Security::isLoginBlocked($email);       // bool
Security::recordFailedLogin($email);    // void — logs both per-email and per-IP
```

### 9.6 Input Validation

```php
use Core\Security\Security;

Security::validateEmail('user@example.com');     // bool
Security::validatePhone('0712345678');            // bool — Tanzania format
Security::validateAmount(5000, min: 100, max: 10_000_000); // bool

// Password strength check — returns array of error messages (empty = valid)
$errors = Security::validatePassword('SecurePass1');
// Must be: 8+ chars, uppercase, lowercase, number
```

### 9.7 File Upload Security

```php
// Validate an uploaded file
$errors = Security::validateUpload(
    file: $_FILES['avatar'],
    allowedTypes: ['image/jpeg', 'image/png', 'image/gif'],
    maxBytes: 2 * 1024 * 1024  // 2 MB
);

if (!empty($errors)) {
    // show errors
}

// Generate a safe random filename
$safeName = Security::safeUploadName($_FILES['avatar']['name']);
// e.g. "a3f7c9b1d4e2f6a8.jpg"

move_uploaded_file($_FILES['avatar']['tmp_name'], STORAGE_PATH . '/uploads/' . $safeName);
```

Real MIME type is detected via `finfo`, not the spoofable `Content-Type` header. The following extensions are always blocked regardless of MIME type: `php`, `php3–5`, `phtml`, `phar`, `exe`, `sh`, `py`, `rb`, `pl`.

### 9.8 AES-256-GCM Encryption

For encrypting sensitive data at rest (e.g. API credentials, personal data):

```php
$key = env('ENCRYPTION_KEY'); // must be 32 bytes

// Encrypt
$ciphertext = Security::encrypt('sensitive data', $key);

// Decrypt — returns null if tampered or wrong key
$plain = Security::decrypt($ciphertext, $key);
```

Uses a random 12-byte IV and GCM authentication tag per encryption. Tampered ciphertext returns `null` instead of corrupt data.

### 9.9 Bot / Honeypot Protection

Add the invisible honeypot field to any form. Bots typically fill all fields — legitimate users won't see it.

```php
// In your view
<form method="POST" action="/register">
    <?= csrf_field() ?>
    <?= \Core\Security\Security::honeypotField() ?>
    <!-- visible fields below -->
</form>
```

```php
// In your controller, at the top of the handler
if (Security::isBot()) {
    $this->redirect('/register'); // silent discard
    return;
}
```

### 9.10 Security Logging

All security events are written to `storage/logs/security_YYYY-MM-DD.log`.

```php
Security::log('payment_failed', [
    'reference' => $ref,
    'amount'    => $amount,
    'reason'    => 'insufficient funds',
]);
```

Each log entry is a JSON line:
```json
{"time":"2025-06-01 14:32:11","event":"payment_failed","ip":"197.x.x.x","ua":"Mozilla/5.0...","context":{"reference":"TXN-ABC123","amount":5000}}
```

---

## 10. Middleware

Middleware runs between the router and your controller. Each class must have a `handle()` method returning `bool` — return `false` to stop the chain.

### 10.1 Built-in Middleware

**AuthMiddleware** — Redirects unauthenticated users to `/login`.

```php
$router->get('/settings', [SettingsController::class, 'index'], [
    AuthMiddleware::class,
]);
```

**CsrfMiddleware** — Verifies CSRF token on all non-GET requests. Applied globally (not per-route) — you don't need to add it manually.

**RateLimitMiddleware** — Per-IP, per-URI rate limiting. Constructor args: `(max, window_seconds)`.

```php
// 10 attempts per 60 seconds on this route
$router->post('/login', [AuthController::class, 'login'], [
    [RateLimitMiddleware::class, 10, 60],
]);
```

### 10.2 Creating Custom Middleware

```php
<?php
// core/Middleware/AdminMiddleware.php

namespace Core\Middleware;

use Core\Auth\Auth;
use Core\Http\Request;
use Core\Http\Response;

class AdminMiddleware
{
    public function __construct(
        private Request $request,
        private Response $response
    ) {}

    public function handle(): bool
    {
        $user = Auth::user();

        if (!$user || $user['role'] !== 'admin') {
            $this->response->abort(403, 'Admin access required.');
            return false;
        }

        return true;
    }
}
```

```php
// routes/web.php
use Core\Middleware\AdminMiddleware;

$router->get('/admin', [AdminController::class, 'index'], [
    AuthMiddleware::class,
    AdminMiddleware::class,
]);
```

### 10.3 Middleware Execution Order

Middleware runs **in the order listed**. If any middleware returns `false`, subsequent middleware and the controller are not called.

```php
[AuthMiddleware::class, AdminMiddleware::class, [RateLimitMiddleware::class, 60, 60]]
//  1. Check logged in  2. Check admin role  3. Check rate limit  → controller
```

---

## 11. Payment Gateways

All gateway classes live in `core/Payment/`. API keys are stored in `config/payment.php`.

---

### 11.1 TanzaniaPayment — Mobile Money (M-Pesa, Tigo, Airtel, Halopesa)

**Supported networks:**

| Prefix | Provider | Network |
|--------|----------|---------|
| 074, 075, 076 | M-Pesa | Vodacom Tanzania |
| 071, 065, 067 | Tigo Pesa | Tigo Tanzania |
| 068, 069, 078 | Airtel Money | Airtel Tanzania |
| 061, 062 | Halopesa | Halotel Tanzania |

**config/payment.php keys required:**

```php
'mpesa' => [
    'base_url'              => 'https://openapi.m-pesa.com',
    'public_key'            => 'YOUR_MPESA_PUBLIC_KEY',    // Vodacom public cert
    'api_key'               => 'YOUR_MPESA_API_KEY',
    'service_provider_code' => 'YOUR_SERVICE_PROVIDER_CODE',
    'origin'                => 'yourdomain.com',
    'callback_url'          => 'https://yourdomain.com/callback/mpesa',
],
'tigo' => [
    'base_url'     => 'https://secure.tigo.com/v1/tigo',
    'token_url'    => 'https://secure.tigo.com/v1/tigo/oauth/token',
    'username'     => 'YOUR_TIGO_USERNAME',
    'password'     => 'YOUR_TIGO_PASSWORD',
    'merchant_id'  => 'YOUR_MERCHANT_ID',
    'account'      => 'YOUR_MERCHANT_ACCOUNT',
    'pin'          => 'YOUR_MERCHANT_PIN',
    'callback_url' => 'https://yourdomain.com/callback/tigo',
],
'airtel' => [
    'base_url'      => 'https://openapi.airtel.africa',
    'client_id'     => 'YOUR_AIRTEL_CLIENT_ID',
    'client_secret' => 'YOUR_AIRTEL_CLIENT_SECRET',
    'callback_url'  => 'https://yourdomain.com/callback/airtel',
],
'halotel' => [
    'base_url'      => 'https://halopesa.co.tz',
    'merchant_id'   => 'YOUR_HALOTEL_MERCHANT_ID',
    'merchant_pass' => 'YOUR_HALOTEL_MERCHANT_PASSWORD',
    'callback_url'  => 'https://yourdomain.com/callback/halotel',
],
```

**Usage:**

```php
use Core\Payment\TanzaniaPayment;

$pay = new TanzaniaPayment();

// Auto-detect network from phone number prefix
$result = $pay->pay('0712345678', 5000, 'TXN-ORDER001');
// Detects: Vodacom → calls mpesaPush automatically

// Or call a specific provider directly
$result = $pay->mpesaPush('0712345678',  5000, 'TXN-001');
$result = $pay->tigoPush('0716543210',   2000, 'TXN-002');
$result = $pay->airtelPush('0682345678', 1000, 'TXN-003');
$result = $pay->halopesaPush('0622345678', 3000, 'TXN-004');
```

**Phone number formats accepted:**
- Local: `0712345678`
- With country code: `255712345678` or `+255712345678`

**Response structure (success):**

```php
// M-Pesa success
['output_ResponseCode' => 'INS-0', 'output_ResponseDesc' => 'Request processed successfully', ...]

// Error
['error' => 'cURL error message or API error description']
```

**Callback handler:**

```php
// PaymentController.php — the framework handles routing automatically
// POST /callback/mpesa → PaymentController::callback()
// The callback is verified and the transaction status updated in the DB.
```

---

### 11.2 SelcomPayment — Wallet, Card, Utility, QR

Selcom aggregates **all mobile wallets + 35+ banks** via a single API. Auth: **HMAC-SHA256** (signing field values, not the full body — per official Selcom spec).

Get API keys: email `info@selcom.net` · Docs: https://developers.selcommobile.com

**config/payment.php keys required:**

```php
'selcom' => [
    'base_url'     => 'https://apigw.selcommobile.com',
    'api_key'      => 'YOUR_SELCOM_API_KEY',
    'api_secret'   => 'YOUR_SELCOM_API_SECRET',
    'vendor'       => 'YOUR_VENDOR_CODE',
    'callback_url' => 'https://yourdomain.com/callback/selcom',
    'cancel_url'   => 'https://yourdomain.com/payment/cancelled',
    'redirect_url' => 'https://yourdomain.com/payment/success',
],
```

**Wallet Pull (USSD push to any mobile wallet or bank):**

```php
use Core\Payment\SelcomPayment;

$selcom = new SelcomPayment();

$result = $selcom->walletPull(
    phone: '0712345678',
    amount: 10000,
    transId: 'SEL-' . uniqid()
);
```

**Card Payment (Visa / Mastercard checkout):**

```php
// Step 1 — Create order, get a checkout URL
$result = $selcom->createCardOrder(
    transId: 'CARD-001',
    amount: 50000,
    phone: '0712345678',
    buyer: [
        'email'      => 'amina@example.com',
        'first_name' => 'Amina',
        'last_name'  => 'Juma',
        'city'       => 'Dar es Salaam',
    ]
);

// Step 2 — Get the redirect URL and send user there
$urlResult = $selcom->getCardOrderUrl('CARD-001');
$checkoutUrl = $urlResult['data']['url'] ?? null;
$this->redirect($checkoutUrl);
```

**Utility Payment (LUKU electricity, water, TV, insurance):**

```php
$result = $selcom->utilityPayment(
    transId: 'UTIL-001',
    utilityCode: 'LUKU',          // TANESCO electricity token
    utilityRef: '12345678901',    // customer meter number
    amount: 20000,
    phone: '0712345678'
);
```

**Transaction Status:**

```php
$status = $selcom->queryStatus('SEL-ORDER001');
```

---

### 11.3 AzamPayment — MNO Checkout, Bank OTP, Payment Links

AzamPay supports all MNOs and CRDB/NMB bank checkout. Auth: **OAuth2 Bearer Token + X-API-KEY header**.

Register a sandbox app: https://developers.azampay.co.tz/sandbox/registerapp

**config/payment.php keys required:**

```php
'azampay' => [
    'sandbox'       => true,            // false for production
    'app_name'      => 'YOUR_APP_NAME',
    'client_id'     => 'YOUR_AZAMPAY_CLIENT_ID',
    'client_secret' => 'YOUR_AZAMPAY_CLIENT_SECRET',
    'api_key'       => 'YOUR_AZAMPAY_API_KEY',
    'callback_url'  => 'https://yourdomain.com/callback/azampay',
],
```

**Mobile Checkout (push to any MNO):**

```php
use Core\Payment\AzamPayment;

$azam = new AzamPayment();

$result = $azam->mobileCheckout(
    phone: '0712345678',
    amount: 15000,
    externalId: 'AZ-ORDER001',
    provider: ''   // auto-detected from phone prefix; or pass 'Mpesa','Tigo','Airtel','Halopesa'
);
```

**Bank Checkout (CRDB / NMB with OTP):**

```php
$result = $azam->bankCheckout(
    bankProvider: 'CRDB',
    accountNumber: '01J1234567',
    mobileNumber: '0712345678',
    otp: '123456',            // OTP sent to customer's phone by AzamPay
    amount: 100000,
    externalId: 'AZ-BANK001',
    merchantName: 'My Shop'
);
```

**Generate a Payment Link:**

```php
$result = $azam->generatePaymentLink(
    amount: 25000,
    externalId: 'LINK-001',
    provider: 'Mpesa'
);
$paymentUrl = $result['data']['url'] ?? null;
```

**Transaction Status:**

```php
$status = $azam->transactionStatus('AZ-ORDER001', 'Mpesa');
```

---

### 11.4 BankPayment — CRDB, NMB, Stanbic, DTB

Direct bank API integrations using **OAuth2 client_credentials**. Contact each bank's developer portal to obtain API access.

| Bank | Contact |
|------|---------|
| CRDB | developer@crdbbank.co.tz |
| NMB | api@nmbbank.co.tz |
| Stanbic | digitalbusiness.tz@stanbic.com |
| DTB | dtb.tz@dtbafrica.com |

**config/payment.php keys required (one block per bank):**

```php
'crdb' => [
    'base_url'         => 'https://openbanking.crdbbank.co.tz',
    'token_url'        => 'https://openbanking.crdbbank.co.tz/oauth/token',
    'client_id'        => 'YOUR_CRDB_CLIENT_ID',
    'client_secret'    => 'YOUR_CRDB_CLIENT_SECRET',
    'merchant_account' => 'YOUR_CRDB_MERCHANT_ACCOUNT',
    'callback_url'     => 'https://yourdomain.com/callback/crdb',
],
// nmb, stanbic, dtb follow the same structure
```

**Push Collection (customer pays into your account):**

```php
use Core\Payment\BankPayment;

$bank = new BankPayment();

// CRDB
$result = $bank->crdbPush(
    accountNumber: '0150123456789',  // customer's CRDB account
    amount: 500000,
    reference: 'CRDB-INV001',
    description: 'Invoice #1001 payment'
);

// NMB
$result = $bank->nmbPush('01234567890', 200000, 'NMB-ORDER002');

// Stanbic
$result = $bank->stanbicPush('9100001234567', 750000, 'STB-PAY003');

// DTB
$result = $bank->dtbPush('1234567890123', 100000, 'DTB-TXN004');
```

**Check Transaction Status:**

```php
$status = $bank->crdbStatus('CRDB-INV001');
$status = $bank->nmbStatus('NMB-ORDER002');
```

**B2C Disbursement (pay out to a bank account):**

```php
// Send money from your merchant account to a customer
$result = $bank->disburseToBankAccount(
    bank: 'CRDB',                 // CRDB | NMB | STANBIC
    toAccount: '0150987654321',
    amount: 250000,
    reference: 'PAYOUT-001'
);
```

---

### 11.5 Payment Callbacks

Payment providers POST to your callback URLs when a transaction completes. The framework handles all routing automatically.

**How it works:**

1. Provider POSTs to e.g. `https://yourdomain.com/callback/selcom`
2. `CsrfMiddleware` skips CSRF check (callback URLs are pre-excluded)
3. `PaymentController::callback()` is called
4. Signature is verified (HMAC for Selcom, X-API-KEY for AzamPay)
5. Transaction status is updated in the database
6. `{"status":"received"}` is returned to the provider

**Callback URLs to configure in each gateway's dashboard:**

| Provider | Callback URL |
|----------|-------------|
| M-Pesa | `https://yourdomain.com/callback/mpesa` |
| Tigo | `https://yourdomain.com/callback/tigo` |
| Airtel | `https://yourdomain.com/callback/airtel` |
| Halopesa | `https://yourdomain.com/callback/halotel` |
| Selcom | `https://yourdomain.com/callback/selcom` |
| AzamPay | `https://yourdomain.com/callback/azampay` |
| CRDB | `https://yourdomain.com/callback/crdb` |
| NMB | `https://yourdomain.com/callback/nmb` |
| Stanbic | `https://yourdomain.com/callback/stanbic` |
| DTB | `https://yourdomain.com/callback/dtb` |

> All callback URLs must be **HTTPS** in production.

> **Path prefix:** Replace `https://yourdomain.com` with your real origin. If the app is in a subdirectory and/or you use default `APP_PRETTY_URLS=false`, the provider must POST to URLs that reach `index.php`, e.g. `https://yourdomain.com/SwiftPHP/public/index.php/callback/mpesa`. You can copy the exact path from `<?= url('callback/mpesa') ?>` in a temporary view or from your browser’s address bar after navigating to a route.

### 11.6 Full Payment Flow Example

```php
// 1. User submits phone + amount
// app/Controllers/PaymentController.php → process()

$phone     = $this->request->post('phone');
$amount    = (float) $this->request->post('amount');
$reference = 'TXN-' . strtoupper(bin2hex(random_bytes(8)));

// 2. Validate
if (!Security::validatePhone($phone)) { /* error */ }
if (!Security::validateAmount($amount, 100, 10_000_000)) { /* error */ }

// 3. Save as pending
DB::execute(
    "INSERT INTO transactions (reference, phone, amount, status, created_at) VALUES (?, ?, ?, 'pending', NOW())",
    [$reference, $phone, $amount]
);

// 4. Push payment to provider
$tz     = new TanzaniaPayment();
$result = $tz->pay($phone, $amount, $reference);  // auto-detects MNO

// 5. Update status to 'processing' or 'failed'
DB::execute("UPDATE transactions SET status = ?, gateway_response = ? WHERE reference = ?",
    [isset($result['error']) ? 'failed' : 'processing', json_encode($result), $reference]
);

// 6. When provider sends callback → PaymentController::callback()
// → status updated to 'completed' or 'failed'
// → you can query: $tx = Transaction::findByReference($reference);
```

---

## 12. Request & Response

### 12.1 The Request Object

Available as `$this->request` in any controller or via the closure argument `$req`.

```php
// HTTP method
$this->request->method();          // 'GET', 'POST', 'PUT', 'DELETE'

// Current URI (no query string)
$this->request->uri();             // '/products/5'

// Query string parameters ($_GET)
$this->request->get('page', 1);    // second arg is default

// POST body parameters
$this->request->post('name');
$this->request->post('amount', 0);

// Route parameters ({id} etc.)
$this->request->param('id');

// All GET + POST merged
$this->request->all();

// JSON body (for API requests with Content-Type: application/json)
$data = $this->request->json();    // decoded array

// File uploads
$file = $this->request->file('avatar'); // $_FILES['avatar'] array or null

// Headers
$this->request->header('Authorization');

// Bearer token (extracts from Authorization: Bearer xxx)
$this->request->bearerToken();

// Client IP
$this->request->ip();

// Ajax detection
$this->request->isAjax();          // true if X-Requested-With: XMLHttpRequest
```

### 12.2 The Response Object

Available as `$this->response` in any controller or via the closure argument `$res`.

```php
// Render a view (wrapped in layout)
$this->response->view('products/index', ['products' => $products]);

// Send JSON
$this->response->json(['ok' => true]);
$this->response->json(['error' => 'not found'], 404);

// Redirect (same-host `/path` values are normalized with url() — see §16)
$this->response->redirect('/dashboard');
$this->response->redirect('/login', 301);   // permanent redirect

// Set HTTP status code
$this->response->setStatus(422);

// Send a custom header
$this->response->header('X-Custom', 'value');

// Abort with error page
$this->response->abort(403, 'Forbidden.');
$this->response->abort(404, 'Page not found.');

// File download
$this->response->download('/path/to/file.pdf', 'invoice.pdf');
```

---

## 13. Helper Functions

These functions are globally available (no `use` statement needed).

### base_path()

Returns the URL path prefix of the application (no trailing slash), or an empty string when the app is at the domain root.

Resolution order:

1. `APP_BASE_PATH` in `.env` (if set), e.g. `/SwiftPHP/public`
2. Else the path component of `APP_URL` (if it is not `/` alone)
3. Else `dirname($_SERVER['SCRIPT_NAME'])` (typical: directory containing `index.php`)

```php
base_path();   // e.g. "/SwiftPHP/public" or ""
```

### url()

Builds a **root-relative** URL for routes and static files under `public/`.

- **Routes (default):** With `APP_PRETTY_URLS=false` (default), links use the front controller so Apache does not need mod_rewrite for every path:  
  `url('login')` → `/SwiftPHP/public/index.php/login`  
  `url('pay/process')` → `/SwiftPHP/public/index.php/pay/process`
- **Pretty URLs:** With `APP_PRETTY_URLS=true`, the same calls omit `index.php` (your server must route `/SwiftPHP/public/login` to `index.php`).
- **Home:** `url('')` → `/SwiftPHP/public/` (or `/` at site root).
- **Static assets** (extension `.css`, `.js`, images, fonts, `.map`, etc.): served directly, never through `index.php`:  
  `url('css/app.css')` → `/SwiftPHP/public/css/app.css`

Always output with `e()` in HTML attributes:

```php
<a href="<?= e(url('dashboard')) ?>">Dashboard</a>
<form action="<?= e(url('login')) ?>" method="POST">
```

In JavaScript, inject a safe string from PHP:

```php
const endpoint = <?= json_encode(url('pay/process')) ?>;
```

### e()

Escape a string for safe HTML output. **Always use this when echoing user data.**

```php
echo e($user['name']);    // ampersands, quotes, tags all escaped
echo e('<script>alert(1)</script>');  // → &lt;script&gt;alert(1)&lt;/script&gt;
```

### csrf_token() / csrf_field()

```php
$token = csrf_token();    // returns the token string
echo csrf_field();         // <input type="hidden" name="_csrf" value="...">
```

### old()

Repopulate form fields after validation failure. Reads from `$_POST`.

```php
<input name="email" value="<?= old('email') ?>">
<input name="name"  value="<?= old('name', 'Default') ?>">
```

### flash()

```php
// Set (survives one redirect)
flash('success', 'Order placed!');
flash('error', 'Something went wrong.');

// Get and clear (call once, then it's gone)
$msg = flash('success');  // 'Order placed!' or null
```

### tzs()

Format a number as Tanzanian Shillings.

```php
echo tzs(50000);      // TZS 50,000.00
echo tzs(1500.5);     // TZS 1,500.50
```

### env()

Read a value from the environment (`.env` file or server environment).

```php
$key  = env('MPESA_API_KEY');
$mode = env('APP_ENV', 'production');   // second arg is default
```

### dd()

Dump one or more variables and stop execution (debugging only — remove before production).

```php
dd($user);
dd($request->all(), $errors);
```

### view()

Render a view template without a controller (used internally by the router for closure routes).

```php
$router->get('/about', fn($req, $res) => $res->view('about'));
// internally calls view('about')
```

---

## 14. Error Handling

### 14.1 404 Pages

When no route matches, the router renders `app/Views/errors/404.php` (wrapped in the layout). Create or customise this file freely:

```php
// app/Views/errors/404.php
<?php $title = '404 — Not Found'; ?>

<div class="error-page">
    <h1>404</h1>
    <p>That page doesn't exist.</p>
    <a href="<?= e(url('')) ?>">Go Home</a>
</div>
```

### 14.2 Aborting with an Error

From any controller:

```php
$product = Product::find($id);
if (!$product) {
    $this->abort(404, 'Product not found.');
}

if ($user['role'] !== 'admin') {
    $this->abort(403, 'You do not have permission.');
}
```

### 14.3 Debug vs Production Errors

**Development** (`APP_DEBUG=true`): Real database and PHP errors are displayed.

**Production** (`APP_DEBUG=false`): Generic safe messages are shown; real errors are written to `storage/logs/`. The `debug` flag in `config/app.php` uses `filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN)`.

### 14.4 Payment Logs

All payment callback data is logged automatically to `storage/logs/`:

| File | Contents |
|------|---------|
| `payments_YYYY-MM-DD.log` | M-Pesa / Tigo / Airtel / Halopesa callbacks |
| `selcom_YYYY-MM-DD.log` | Selcom callbacks |
| `azampay_YYYY-MM-DD.log` | AzamPay callbacks |
| `bank_payments_YYYY-MM-DD.log` | Bank callbacks |
| `security_YYYY-MM-DD.log` | CSRF failures, rate limit hits, signature failures |

---

## 15. Production Checklist

Go through every item before going live.

### 15.1 Environment

- [ ] `.env` file created with real credentials — **never committed to git**
- [ ] `APP_ENV=production` in `.env`
- [ ] `APP_DEBUG=false` in `.env`
- [ ] `APP_URL` set to your real domain with `https://`
- [ ] `DB_PASSWORD` is a strong password, not blank

### 15.2 Web Server

- [ ] Document root points to `public/` only
- [ ] Apache: `AllowOverride` includes `FileInfo` (or `All`) for the `public/` directory so `public/.htaccess` is applied; `mod_dir` and/or `mod_rewrite` enabled as needed
- [ ] Nginx: `try_files` routes non-file requests to `index.php` (see [§1](#1-requirements--installation))
- [ ] HTTPS enabled (Let's Encrypt / paid cert)
- [ ] PHP 8.1+ installed with: `pdo_mysql`, `openssl`, `curl`, `fileinfo`, `mbstring`

### 15.3 Database

- [ ] Database user has only `SELECT`, `INSERT`, `UPDATE`, `DELETE` on the app DB (not `GRANT`, `DROP`, etc.)
- [ ] `database.php` reads credentials from `.env`
- [ ] DB password is not empty

### 15.4 Payment Gateways

- [ ] All payment API keys are real (not sandbox) values set in `.env`
- [ ] `azampay.sandbox` is `false`
- [ ] Callback URLs updated to production `https://` domain in each gateway's dashboard
- [ ] Callback URLs in each provider dashboard match your live routes. If `APP_PRETTY_URLS=false`, use the **`index.php`** form, e.g. `https://yourdomain.com/callback/mpesa` → often `https://yourdomain.com/SwiftPHP/public/index.php/callback/mpesa` when the app is in a subdirectory.
- [ ] If `APP_PRETTY_URLS=true`, you may register `https://yourdomain.com/callback/{provider}` (or your real path prefix) **only** if the server forwards those URLs to `index.php`

### 15.5 Security

- [ ] `storage/` directory is **not accessible** from the web (it's outside `public/` — this is already correct)
- [ ] `config/` directory is **not accessible** from the web (also outside `public/` — correct)
- [ ] `public/.htaccess` has `Options -Indexes` (already added by the framework)
- [ ] HTTPS is enforced — HSTS header activates automatically when `$_SERVER['HTTPS']` is set
- [ ] `Security::setSecureHeaders()` is called in `public/index.php` (already in place)

### 15.6 Permissions (Linux servers)

```bash
# Web server user (e.g. www-data) needs write access to storage only
chmod -R 755 /var/www/SwiftPHP
chmod -R 775 /var/www/SwiftPHP/storage
chown -R www-data:www-data /var/www/SwiftPHP/storage

# Config and .env should not be world-readable
chmod 640 /var/www/SwiftPHP/.env
chmod 640 /var/www/SwiftPHP/config/payment.php
```

### 15.7 Rate Limit Cache Cleanup

Rate limit files accumulate in `storage/cache/rate_limits/`. Add a cron job to clean files older than 24 hours:

```bash
# crontab -e
0 3 * * * find /var/www/SwiftPHP/storage/cache/rate_limits -name "*.json" -mtime +1 -delete
```

### 15.8 Log Rotation

Payment and security logs grow daily. Add rotation:

```bash
# /etc/logrotate.d/swiftphp
/var/www/SwiftPHP/storage/logs/*.log {
    daily
    rotate 30
    compress
    missingok
    notifempty
}
```

---

## 16. URLs, Base Path & Apache

This section explains how SwiftPHP builds links and how the server must deliver requests to `public/index.php`.

### 16.1 Why hardcoded paths break

If you write `href="/login"`, the browser goes to `https://host/login` — **not** to your app when it lives under `https://host/SwiftPHP/public/`. Always use **`url('login')`** (and `e()` in attributes).

### 16.2 `base_path()` and `APP_URL`

`base_path()` is the URL segment **before** the route (e.g. `/SwiftPHP/public`). It is used by both `url()` and `Request::uri()` so routing and links stay aligned.

It is resolved in this order:

1. **`APP_BASE_PATH`** in `.env` (optional manual override).
2. **`APP_URL`** — if the URL contains a path (not just `http://localhost`), that path is used, e.g. `APP_URL=http://localhost/SwiftPHP/public/` → `/SwiftPHP/public`.
3. Otherwise **`dirname(SCRIPT_NAME)`** (usual when the web server reports `SCRIPT_NAME` as `/SwiftPHP/public/index.php`).

Set **`APP_URL`** to the full public base URL of the site, including any subdirectory.

### 16.3 `url()` — front controller vs pretty URLs

| `APP_PRETTY_URLS` | Example `url('login')` (app under `/SwiftPHP/public`) |
|-------------------|--------------------------------------------------------|
| `false` (default) | `/SwiftPHP/public/index.php/login` |
| `true` | `/SwiftPHP/public/login` |

Default **`false`** avoids Apache **404** on hosts where `.htaccess` rewrite / `FallbackResource` is not applied (e.g. `AllowOverride None`). PHP still receives the path after `index.php` via **PATH_INFO**.

Static files (`css/app.css`, `js/app.js`, images, fonts, …) **never** include `index.php` in the generated URL.

### 16.4 `Request::uri()` and the router

The router matches routes like `/login` and `/pay/process`. `Request::uri()`:

1. Takes `REQUEST_URI` (without query string).
2. Strips **`base_path()`** if the URI starts with it.
3. Normalises a leading `/index.php` segment so `/SwiftPHP/public/index.php/login` becomes `/login` for matching.

Route definitions in `routes/web.php` stay **without** `index.php`.

### 16.5 `public/.htaccess`

The shipped `.htaccess` uses:

- **`FallbackResource index.php`** (Apache `mod_dir`) so missing files are passed to the front controller when overrides are allowed.
- A **`mod_rewrite`** block when `mod_dir` is unavailable.

If you still get Apache’s plain “Not Found” for pretty URLs, either enable overrides / modules or keep **`APP_PRETTY_URLS=false`** and use the generated **`index.php/...`** links.

### 16.6 Nginx

Point `root` at the `public/` directory and forward non-file requests to `index.php`, for example:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

If the app is only exposed under a sub-path, mirror that path in `location` and in `APP_URL`, or mount the vhost `root` directly to `public/` and use a dedicated hostname — see your distribution’s “PHP subdirectory” examples. **`url()`** still generates correct links as long as `APP_URL` matches how users reach the site.

### 16.7 Redirects from PHP

`Core\Http\Response::redirect()` prepends the same rules as `url()` for same-host paths starting with `/` (but not `//`), so `$this->redirect('/dashboard')` works from controllers and middleware.

---

## 17. CLI (`swift`) — migrations & users

SwiftPHP ships a small command-line entrypoint at the **project root**: `swift` (run with `php swift …`). It is intentionally similar to Laravel’s `php artisan` workflow, but implemented in plain PHP with **no Composer** requirement.

All commands assume:

- You are in the project directory (next to `public/`).
- `.env` exists and `DB_*` credentials point at a **real database** (create an empty schema first; `swift migrate` does not run `CREATE DATABASE`).

### 17.1 Command reference

| Command | Purpose |
|---------|---------|
| `php swift help` | Show usage. |
| `php swift migrate` | Run any pending `*.sql` files in `database/migrations/` in alphabetical order; record each filename in the `migrations` table. |
| `php swift migrate:status` | List applied migrations (batch + timestamp). |
| `php swift user:create <name> <email> <password> [--admin]` | Insert a user via `Auth::register()`; optional `--admin` sets `role` to `admin`. |

Examples:

```bash
cd /path/to/SwiftPHP

php swift migrate
php swift migrate:status

php swift user:create "Amina Juma" amina@example.com SecurePass1
php swift user:create "Admin" ops@example.com SecurePass1 --admin
```

### 17.2 How migrations work

1. On first `migrate`, SwiftPHP creates a **`migrations`** table (if missing) with columns: `id`, `migration` (filename), `batch`, `run_at`.
2. Every `*.sql` file under `database/migrations/` is considered. Files whose basename already exists in `migrations` are **skipped**.
3. Each new file is executed as **raw SQL** (multi-statement files are supported). Line comments starting with `--` are stripped before execution.
4. After a successful run, a row is inserted so the same file never runs twice.

Add a new migration by adding a new file with a **sortable name** (timestamp prefix recommended), e.g. `2025_06_01_000001_add_invoice_table.sql`, then run `php swift migrate` again.

### 17.3 Creating users from the CLI

`user:create` uses the same whitelist as the web layer (`name`, `email`, `password`) and the same password policy as `Security::validatePassword()` (length + upper + lower + digit). Duplicate emails exit with an error.

After a normal user is created, they can log in at your app’s `/login` route (see [§8](#8-authentication)).

### 17.4 Laravel comparison

| Laravel | SwiftPHP |
|---------|----------|
| `php artisan migrate` | `php swift migrate` |
| `php artisan migrate:status` | `php swift migrate:status` |
| `php artisan db:seed` / tinker | No built-in seeder runner — use `user:create` or a one-off PHP script that boots `ROOT_PATH` like `swift` does. |

### 17.5 Executable shortcut (optional)

On Linux/macOS you can mark the file executable and run `./swift help` after fixing line endings if needed:

```bash
chmod +x swift
./swift migrate
```

---

## Appendix — Quick Reference Card

### Routing

```php
$router->get('/path',    handler, [middleware]);
$router->post('/path',   handler, [middleware]);
$router->put('/path',    handler, [middleware]);
$router->delete('/path', handler, [middleware]);
```

### Controller Shortcuts

```php
$this->view('template', $data);
$this->json($data, $status);
$this->redirect('/url');   // same-host /path → passed through url()
$this->validate(['field' => 'required|min:3|max:100|email|numeric']);
$this->auth();            // current user
$this->abort(404, 'msg');
$this->request->post('key');
$this->request->param('id');
```

### Database

```php
DB::query($sql, $bindings);
DB::first($sql, $bindings);
DB::execute($sql, $bindings);
DB::lastInsertId();
DB::beginTransaction(); DB::commit(); DB::rollback();

MyModel::all();
MyModel::find($id);
MyModel::where($col, $val);
MyModel::firstWhere($col, $val);
MyModel::create($data);
MyModel::update($id, $data);
MyModel::delete($id);
MyModel::count();
```

### Auth

```php
Auth::register(['name','email','password']);
Auth::attempt($email, $password);
Auth::check();  Auth::user();  Auth::id();
Auth::logout();
Auth::generateResetToken($email);
Auth::resetPassword($token, $newPassword);
```

### Security

```php
Security::setSecureHeaders();
Security::csrfToken();   Security::verifyCsrf();
Security::e($str);
Security::rateLimit($key, $max, $window);
Security::isLoginBlocked($email);
Security::recordFailedLogin($email);
Security::validateEmail($email);
Security::validatePhone($phone);
Security::validateAmount($amount, $min, $max);
Security::validatePassword($password);
Security::validateUpload($file, $types, $maxBytes);
Security::safeUploadName($originalName);
Security::encrypt($data, $key);
Security::decrypt($encoded, $key);
Security::honeypotField();   Security::isBot();
Security::log($event, $context);
```

### CLI (`swift`)

```bash
php swift help
php swift migrate
php swift migrate:status
php swift user:create "Name" email@example.com Password1 --admin
```

### Helpers

```php
base_path();           // URL prefix, e.g. "/SwiftPHP/public"
url('path');           // root-relative URL (see §16)
e($string)
csrf_token()   csrf_field()
old('field', $default)
flash('key', $message)   flash('key')
tzs($amount)
env('KEY', $default)
dd($var)
```

---

*SwiftPHP — Built for Tanzania 🇹🇿 — MIT License*
