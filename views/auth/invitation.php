<?php
$inApp = isset($currentWorkspace);
?>
<?php if ($inApp): ?>
<header class="page-header">
    <nav class="breadcrumb" aria-label="Breadcrumb"><span class="breadcrumb-current">Invitation</span></nav>
</header>
<div class="page-scroll">
<div class="page-narrow">
<?php endif; ?>
<div class="auth-card">
<?php if ($invitation === null): ?>
    <div class="auth-icon is-alert"><?= icon('alert', 22) ?></div>
    <h1>Invitation not valid</h1>
    <p class="auth-lead">This invitation link has expired, was revoked or was already used. Ask the workspace admin to send a new one.</p>
    <a class="button button-primary button-block" href="<?= url() ?>">Go to Kanso</a>
<?php else: ?>
    <div class="auth-icon"><?= icon('users', 22) ?></div>
    <h1>Invitation to <?= e($invitation->workspaceName) ?></h1>
    <p class="auth-lead">This invitation was sent to <strong><?= e($invitation->email) ?></strong>, but you are logged in as <strong><?= e($user->email) ?></strong>. Log out and continue with the invited account.</p>
    <form method="post" action="<?= url('logout') ?>">
        <?= csrf_field() ?>
        <button class="button button-primary button-block" type="submit">Log out</button>
    </form>
<?php endif; ?>
</div>
<?php if ($inApp): ?>
</div>
</div>
<?php endif; ?>
