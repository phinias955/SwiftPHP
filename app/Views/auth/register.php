<?php $title = 'Register — SwiftPHP'; ?>

<div class="auth-wrap">
    <div class="auth-card">
        <h1 class="auth-title">Create account</h1>
        <p class="auth-subtitle">Join SwiftPHP today — it's free</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= e(url('register')) ?>">
            <?= csrf_field() ?>
            <?= \Core\Security\Security::honeypotField() ?>

            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" class="form-control"
                       value="<?= old('name') ?>" placeholder="Jina lako kamili" required>
                <?php foreach ($errors['name'] ?? [] as $err): ?>
                    <p class="field-error"><?= e($err) ?></p>
                <?php endforeach; ?>
            </div>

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
                       placeholder="Min 8 chars, uppercase, lowercase, number" required>
                <?php foreach ($errors['password'] ?? [] as $err): ?>
                    <p class="field-error"><?= e($err) ?></p>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn-primary btn-full" style="margin-top:.5rem;">Create Account</button>
        </form>

        <p style="text-align:center;margin-top:1.5rem;font-size:.88rem;color:var(--color-muted);">
            Already have an account? <a href="<?= e(url('login')) ?>" style="color:var(--color-primary);font-weight:600;">Sign in</a>
        </p>
    </div>
</div>
