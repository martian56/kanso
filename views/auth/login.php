<div class="auth-card">
<?php if ($invitation !== null): ?>
    <h1>Join <?= e($invitation->workspaceName) ?></h1>
    <p class="auth-lead">Log in as <strong><?= e($invitation->email) ?></strong> to accept the invitation.</p>
<?php else: ?>
    <h1>Log in to Kanso</h1>
<?php endif; ?>
    <form class="auth-form" method="post" action="<?= url('login') ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" required autocomplete="email" value="<?= e(old('email')) ?>" placeholder="you@example.com" autofocus>
        </div>
        <div class="field">
            <div class="field-label-row">
                <label for="password">Password</label>
                <a class="link-muted" href="<?= url('forgot-password') ?>">Forgot password?</a>
            </div>
            <input id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="button button-primary button-block" type="submit">Continue with email</button>
    </form>
    <p class="auth-switch">Don't have an account? <a href="<?= url('register') ?>">Sign up</a></p>
</div>
