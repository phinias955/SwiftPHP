<?php $title = 'SwiftPHP — The Tanzania-ready PHP framework'; ?>

<div class="page-landing">
    <section class="landing-hero" aria-labelledby="landing-hero-title">
        <div class="landing-hero__bg" aria-hidden="true"></div>
        <div class="landing-hero__inner">
            <div class="landing-hero__top">
                <span class="landing-pill">
                    <span class="landing-pill__dot"></span>
                    PHP <?= PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ?>+ · Zero Composer dependency
                </span>
                <span class="landing-pill landing-pill--muted">🇹🇿 Payments for East Africa</span>
            </div>
            <h1 id="landing-hero-title" class="landing-hero__title">
                Build <span class="landing-hero__accent">secure</span> payment apps<br class="landing-br"> without the bloat.
            </h1>
            <p class="landing-hero__lead">
                A minimal MVC framework with M-Pesa, mobile money, banks, and enterprise-grade security — so you ship faster, not heavier.
            </p>
            <div class="landing-hero__actions">
                <?php if (\Core\Auth\Auth::check()): ?>
                    <a href="<?= e(url('pay')) ?>" class="landing-btn landing-btn--primary">Make a payment</a>
                    <a href="<?= e(url('dashboard')) ?>" class="landing-btn landing-btn--ghost">Dashboard</a>
                <?php else: ?>
                    <a href="<?= e(url('register')) ?>" class="landing-btn landing-btn--primary">Get started</a>
                    <a href="<?= e(url('login')) ?>" class="landing-btn landing-btn--ghost">Sign in</a>
                <?php endif; ?>
                <a href="#features" class="landing-btn landing-btn--link">Explore features</a>
            </div>
        </div>
    </section>

    <section class="landing-code" aria-labelledby="landing-code-title">
        <div class="landing-wrap">
            <div class="landing-code__grid">
                <div class="landing-code__panel">
                    <p id="landing-code-title" class="landing-section-label">Developer experience</p>
                    <h2 class="landing-section-title">Routes that read like English.</h2>
                    <p class="landing-section-desc">
                        PSR-4 autoloading, middleware, and a tiny surface area — everything lives in plain PHP you can grep and reason about.
                    </p>
                    <ul class="landing-checklist">
                        <li>Typed controllers &amp; request objects</li>
                        <li>Middleware stacks with rate limits</li>
                        <li>Subdirectory-safe <code class="landing-inline-code">url()</code> helper</li>
                    </ul>
                </div>
                <div class="landing-code__editor" role="region" aria-label="Example route registration">
                    <div class="landing-code__chrome">
                        <span></span><span></span><span></span>
                        <span class="landing-code__filename">routes/web.php</span>
                    </div>
                    <pre class="landing-code__pre"><code><span class="tok-k">use</span> App\Controllers\PaymentController;
<span class="tok-k">use</span> Core\Middleware\AuthMiddleware;

<span class="tok-c1">// Protected checkout</span>
<span class="tok-o">$</span>router<span class="tok-o">-&gt;</span><span class="tok-n">get</span><span class="tok-p">(</span><span class="tok-s1">'/pay'</span><span class="tok-p">,</span> <span class="tok-p">[</span>PaymentController<span class="tok-o">::</span><span class="tok-k">class</span><span class="tok-p">,</span> <span class="tok-s1">'showForm'</span><span class="tok-p">],</span>
    <span class="tok-p">[</span>AuthMiddleware<span class="tok-o">::</span><span class="tok-k">class</span><span class="tok-p">]);</span>

<span class="tok-o">$</span>router<span class="tok-o">-&gt;</span><span class="tok-n">post</span><span class="tok-p">(</span><span class="tok-s1">'/pay/process'</span><span class="tok-p">,</span> <span class="tok-p">[</span>PaymentController<span class="tok-o">::</span><span class="tok-k">class</span><span class="tok-p">,</span> <span class="tok-s1">'process'</span><span class="tok-p">]);</span></code></pre>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-stats" aria-label="Framework highlights">
        <div class="landing-wrap landing-stats__inner">
            <div class="landing-stat">
                <span class="landing-stat__value">10</span>
                <span class="landing-stat__label">Payment gateways</span>
            </div>
            <div class="landing-stat">
                <span class="landing-stat__value">0</span>
                <span class="landing-stat__label">Composer packages required</span>
            </div>
            <div class="landing-stat">
                <span class="landing-stat__value">9</span>
                <span class="landing-stat__label">Security layers out of the box</span>
            </div>
        </div>
    </section>

    <section id="features" class="landing-features" aria-labelledby="landing-features-title">
        <div class="landing-wrap">
            <p class="landing-section-label landing-section-label--dark">Why SwiftPHP</p>
            <h2 id="landing-features-title" class="landing-section-title landing-section-title--dark">Everything you need to collect money online.</h2>
            <p class="landing-section-desc landing-section-desc--center">
                From wallet APIs to bank pushes — one consistent controller flow and logging story.
            </p>
            <div class="landing-features__grid">
                <article class="landing-card">
                    <div class="landing-card__icon" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </div>
                    <h3 class="landing-card__title">Payments-first</h3>
                    <p class="landing-card__text">M-Pesa, Tigo Pesa, Airtel Money, Halopesa, Selcom, AzamPay, CRDB, NMB, Stanbic, and DTB integrations ready to wire to your keys.</p>
                </article>
                <article class="landing-card">
                    <div class="landing-card__icon" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </div>
                    <h3 class="landing-card__title">Security baked in</h3>
                    <p class="landing-card__text">CSRF, XSS-safe helpers, SQL parameter binding, rate limiting, honeypots, AES-256-GCM helpers, and hardened session defaults.</p>
                </article>
                <article class="landing-card">
                    <div class="landing-card__icon" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                    </div>
                    <h3 class="landing-card__title">Zero dependency weight</h3>
                    <p class="landing-card__text">Pure PHP 8.1+ with a built-in PSR-4 autoloader — deploy anywhere PHP runs, including constrained hosts.</p>
                </article>
                <article class="landing-card">
                    <div class="landing-card__icon" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
                    </div>
                    <h3 class="landing-card__title">MVC you can navigate</h3>
                    <p class="landing-card__text">Routers, controllers, models, views, and middleware are separated without magic folders or opaque containers.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="landing-cta" aria-labelledby="landing-cta-title">
        <div class="landing-wrap landing-cta__inner">
            <h2 id="landing-cta-title" class="landing-cta__title">Ready to prototype your next checkout?</h2>
            <p class="landing-cta__text">Create an account, connect your gateway keys in <code class="landing-inline-code landing-inline-code--on-dark">.env</code>, and go live on your own infrastructure.</p>
            <div class="landing-cta__actions">
                <?php if (\Core\Auth\Auth::check()): ?>
                    <a href="<?= e(url('pay')) ?>" class="landing-btn landing-btn--inverse">Start a payment</a>
                <?php else: ?>
                    <a href="<?= e(url('register')) ?>" class="landing-btn landing-btn--inverse">Create free account</a>
                    <a href="<?= e(url('login')) ?>" class="landing-btn landing-btn--outline-inverse">I already have an account</a>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
