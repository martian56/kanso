<div class="auth-card">
<?php if ($invitation !== null): ?>
    <h1>Join <?= e($invitation->workspaceName) ?></h1>
    <p class="auth-lead"><?= e($invitation->invitedByName ?? 'A teammate') ?> invited you as <?= e($invitation->role->name) ?>. Create your account to accept.</p>
<?php else: ?>
    <h1>Create your workspace</h1>
    <p class="auth-lead">Plan your studies, work and life in one calm place.</p>
<?php endif; ?>
    <form class="auth-form" method="post" action="<?= url('register') ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="name">Full name</label>
            <input id="name" name="name" type="text" required maxlength="80" autocomplete="name" value="<?= e(old('name')) ?>" autofocus>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e(old('email', $invitation?->email ?? '')) ?>" placeholder="you@example.com"<?= $invitation !== null ? ' readonly' : '' ?>>
        </div>
        <div class="field">
            <label for="workspace">Your workspace name <span class="muted">(optional)</span></label>
            <input id="workspace" name="workspace" type="text" maxlength="60" value="<?= e(old('workspace')) ?>" placeholder="e.g. Fuad's workspace" aria-describedby="workspace-hint">
            <p class="hint" id="workspace-hint">You become the admin of this workspace and can invite others.</p>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password-hint">
            <p class="hint" id="password-hint">At least 8 characters, with a letter and a number.</p>
        </div>
        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="72" autocomplete="new-password">
        </div>
        <button class="button button-primary button-block" type="submit">Create account</button>
    </form>
    <p class="auth-switch">Already have an account? <a href="<?= url('login') ?>">Log in</a></p>
</div>
