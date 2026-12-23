<div class="auth-card">
<?php if (!$valid): ?>
    <div class="auth-icon is-alert"><?= icon('alert', 22) ?></div>
    <h1>Link expired</h1>
    <p class="auth-lead">This password reset link is invalid or has already been used. Reset links work once and expire after 60 minutes.</p>
    <a class="button button-primary button-block" href="<?= url('forgot-password') ?>">Request a new link</a>
<?php else: ?>
    <h1>Choose a new password</h1>
    <p class="auth-lead">For <strong><?= e($email) ?></strong></p>
    <form class="auth-form" method="post" action="<?= url('reset-password') ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="field">
            <label for="password">New password</label>
            <input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password-hint" autofocus>
            <p class="hint" id="password-hint">At least 8 characters, with a letter and a number.</p>
        </div>
        <div class="field">
            <label for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="72" autocomplete="new-password">
        </div>
        <button class="button button-primary button-block" type="submit">Update password</button>
    </form>
<?php endif; ?>
</div>
