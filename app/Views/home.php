<?php $title = 'SwiftPHP — Tanzania Payment Framework'; ?>

<section class="hero">
    <div class="hero-inner">
        <div class="hero-badge">🇹🇿 Built for Tanzania</div>
        <h1>Fast. Secure. <span class="text-blue">Payments.</span></h1>
        <p class="hero-sub">SwiftPHP integrates M-Pesa, Tigo Pesa, Airtel Money, Selcom, AzamPay, and 4 banks — out of the box.</p>
        <div class="hero-actions">
            <?php if (\Core\Auth\Auth::check()): ?>
                <a href="<?= e(url('pay')) ?>" class="btn-primary">Make a Payment</a>
                <a href="<?= e(url('dashboard')) ?>" class="btn-outline">Dashboard</a>
            <?php else: ?>
                <a href="<?= e(url('register')) ?>" class="btn-primary">Get Started</a>
                <a href="<?= e(url('login')) ?>" class="btn-outline">Sign In</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="features">
    <div class="features-grid">
        <div class="feature-card">
            <div class="feature-icon">💳</div>
            <h3>10 Payment Gateways</h3>
            <p>M-Pesa, Tigo Pesa, Airtel Money, Halopesa, Selcom, AzamPay, CRDB, NMB, Stanbic, DTB.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🔐</div>
            <h3>9-Layer Security</h3>
            <p>CSRF, XSS, SQL injection, rate limiting, AES-256-GCM encryption, and secure sessions.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">⚡</div>
            <h3>Zero Dependencies</h3>
            <p>Pure PHP 8.1. No Composer required. PSR-4 autoloading built in.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🛠</div>
            <h3>MVC Structure</h3>
            <p>Clean separation of routing, controllers, models, views, and middleware.</p>
        </div>
    </div>
</section>
