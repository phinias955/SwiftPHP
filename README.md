# SwiftPHP Framework 🇹🇿

A lightweight, zero-dependency PHP 8.1 MVC framework built for Tanzanian developers.  
Ships with routing, session auth, 9-layer security, and 10 payment gateways out of the box.

---

## At a Glance

| Feature | Detail |
|---------|--------|
| PHP version | 8.1+ |
| Architecture | MVC (Model – View – Controller) |
| Autoloading | PSR-4 (no Composer required) |
| Database | PDO / MySQL · MariaDB |
| Auth | Session-based · bcrypt passwords |
| Security layers | CSRF · XSS · SQL injection · Rate limiting · AES-256-GCM · Secure headers · File upload · Session hardening · Honeypot |
| Payment gateways | M-Pesa · Tigo Pesa · Airtel Money · Halopesa · Selcom · AzamPay · CRDB · NMB · Stanbic · DTB |
| License | MIT |

---

## Documentation

Full reference: **[DOCS.md](DOCS.md)**

Quick links inside DOCS.md:

1. [Requirements & Installation](DOCS.md#1-requirements--installation)
2. [Configuration](DOCS.md#2-configuration)
3. [Directory Structure](DOCS.md#3-directory-structure)
4. [Routing](DOCS.md#4-routing)
5. [Controllers](DOCS.md#5-controllers)
6. [Views & Layouts](DOCS.md#6-views--layouts)
7. [Models & Database](DOCS.md#7-models--database)
8. [Authentication](DOCS.md#8-authentication)
9. [Security](DOCS.md#9-security)
10. [Middleware](DOCS.md#10-middleware)
11. [Payment Gateways](DOCS.md#11-payment-gateways)
12. [Request & Response](DOCS.md#12-request--response)
13. [Helper Functions](DOCS.md#13-helper-functions)
14. [Error Handling](DOCS.md#14-error-handling)
15. [Production Checklist](DOCS.md#15-production-checklist)

---

## 60-Second Quick Start

```bash
# 1. Point your web server document root to /public
# 2. Create the database
mysql -u root -p < database.sql

# 3. Copy environment template and fill in your values
cp .env.example .env

# 4. Open config/app.php and set your base URL
```

```php
// routes/web.php — add your first route
$router->get('/hello', fn($req, $res) => $res->view('hello'));
```

```php
// app/Views/hello.php
<h1>Hello Tanzania! 🇹🇿</h1>
```

Visit `http://localhost/hello` — you're live.
