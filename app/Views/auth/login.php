<?php $title = 'Login — SwiftPHP'; ?>

<div class="auth-wrap">
    <div class="auth-card">
        <h1 class="auth-title">Welcome back</h1>
        <p class="auth-subtitle">Sign in to your account to continue</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= e(url('login')) ?>">
            <?= csrf_field() ?>
            <?= \Core\Security\Security::honeypotField() ?>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= old('email') ?>" placeholder="you@example.com" required>
                <?php foreach ($errors['email'] ?? [] as $err): ?>
                    <p class="field-error"><?= e($err) ?></p>
                <?php endforeach; ?>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control"
                       placeholder="••••••••" required>
                <?php foreach ($errors['password'] ?? [] as $err): ?>
                    <p class="field-error"><?= e($err) ?></p>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn-primary btn-full" style="margin-top:.5rem;">Sign In</button>
        </form>

        <p style="text-align:center;margin-top:1.5rem;font-size:.88rem;color:var(--color-muted);">
            Don't have an account? <a href="<?= e(url('register')) ?>" style="color:var(--color-primary);font-weight:600;">Register</a>
        </p>
    </div>
</div>
