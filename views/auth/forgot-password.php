<?php

use Kanso\Core\App;

$sent = App::instance()->request()?->query('sent') !== null;
$sentTo = App::instance()->session()->get('reset_requested_for');
?>
<div class="auth-card">
<?php if ($sent): ?>
    <div class="auth-icon"><?= icon('inbox', 22) ?></div>
    <h1>Check your email</h1>
    <p class="auth-lead">If an account exists for <strong><?= e(is_string($sentTo) ? $sentTo : 'that address') ?></strong>, we sent a link to reset your password. The link expires in 60 minutes.</p>
    <a class="button button-block" href="<?= url('login') ?>">Back to log in</a>
    <p class="auth-switch">Didn't get it? <a href="<?= url('forgot-password') ?>">Try again</a></p>
<?php else: ?>
    <h1>Reset your password</h1>
    <p class="auth-lead">Enter the email you use for Kanso and we'll send you a reset link.</p>
    <form class="auth-form" method="post" action="<?= url('forgot-password') ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" required autocomplete="email" value="<?= e(old('email')) ?>" placeholder="you@example.com" autofocus>
        </div>
        <button class="button button-primary button-block" type="submit">Send reset link</button>
    </form>
    <p class="auth-switch"><a href="<?= url('login') ?>">Back to log in</a></p>
<?php endif; ?>
</div>
