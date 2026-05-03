<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'SwiftPHP App' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/app.css')) ?>">
</head>
<body>

<nav class="navbar">
    <div class="nav-inner">
        <a href="<?= e(url('')) ?>" class="logo">Swift<span>PHP</span></a>
        <div class="nav-links">
            <?php if (\Core\Auth\Auth::check()): ?>
                <a href="<?= e(url('dashboard')) ?>">Dashboard</a>
                <a href="<?= e(url('pay')) ?>">Pay</a>
                <a href="<?= e(url('logout')) ?>" class="btn-outline">Logout</a>
            <?php else: ?>
                <a href="<?= e(url('login')) ?>">Login</a>
                <a href="<?= e(url('register')) ?>" class="btn-primary">Get Started</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="main-content">
    <?php if ($msg = flash('success')): ?>
        <div class="alert alert-success"><?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($msg = flash('error')): ?>
        <div class="alert alert-error"><?= e($msg) ?></div>
    <?php endif; ?>

    <?= $content ?>
</main>

<footer class="footer">
    <p>Built with <strong>SwiftPHP</strong> &mdash; Made for Tanzania 🇹🇿</p>
</footer>

<script src="<?= e(url('js/app.js')) ?>"></script>
</body>
</html>
