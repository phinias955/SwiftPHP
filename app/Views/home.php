<?php $title = 'SwiftPHP'; ?>

<div class="page-landing">
    <header class="home-intro">
        <p class="home-kicker">SwiftPHP · PHP <?= PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ?>+</p>
        <h1 class="home-title">Payment flows and plain PHP routing.</h1>
        <p class="home-lede">
            MVC layout, middleware, and gateway hooks for Tanzanian operators and banks.
            No Composer requirement — deploy on ordinary shared hosting if you need to.
        </p>
        <div class="home-actions">
            <?php if (\Core\Auth\Auth::check()): ?>
                <a href="<?= e(url('pay')) ?>" class="btn-primary">Pay</a>
                <a href="<?= e(url('dashboard')) ?>" class="btn-outline">Dashboard</a>
            <?php else: ?>
                <a href="<?= e(url('register')) ?>" class="btn-primary">Register</a>
                <a href="<?= e(url('login')) ?>" class="btn-outline">Log in</a>
            <?php endif; ?>
        </div>
    </header>

    <section id="features" class="home-scope" aria-labelledby="home-scope-heading">
        <h2 id="home-scope-heading" class="home-h2">Scope</h2>
        <dl class="home-dl">
            <div class="home-dl__row">
                <dt>Operators &amp; banks</dt>
                <dd>M-Pesa, Tigo Pesa, Airtel Money, Halopesa, Selcom, AzamPay; CRDB, NMB, Stanbic, DTB.</dd>
            </div>
            <div class="home-dl__row">
                <dt>Application layer</dt>
                <dd>Router, controllers, models, views; auth helpers; CSRF on forms; rate limiting middleware.</dd>
            </div>
            <div class="home-dl__row">
                <dt>What it is not</dt>
                <dd>Not a package ecosystem or admin generator — you extend files in <code class="home-code">app/</code> and <code class="home-code">routes/web.php</code> directly.</dd>
            </div>
        </dl>
    </section>

    <footer class="home-foot">
        <p class="home-foot__note">Configure gateways in <code class="home-code">.env</code>, then wire callbacks to the routes already listed in the project.</p>
        <?php if (!\Core\Auth\Auth::check()): ?>
            <p class="home-foot__cta"><a href="<?= e(url('register')) ?>">Open an account</a> or <a href="<?= e(url('login')) ?>">return to a session</a>.</p>
        <?php endif; ?>
    </footer>
</div>
