<?php if ($standalone): ?>
<div class="auth-card">
    <h1>Create a workspace</h1>
    <p class="auth-lead">You are not a member of any workspace yet. Create one, or ask a workspace admin to invite you.</p>
    <form class="auth-form" method="post" action="<?= url('workspaces') ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="name">Workspace name</label>
            <input id="name" name="name" type="text" required minlength="2" maxlength="60" value="<?= e(old('name')) ?>" placeholder="e.g. Study group" autofocus>
        </div>
        <button class="button button-primary button-block" type="submit">Create workspace</button>
    </form>
    <form method="post" action="<?= url('logout') ?>" class="auth-switch">
        <?= csrf_field() ?>
        <button class="link-button" type="submit">Log out</button>
    </form>
</div>
<?php else: ?>
<header class="page-header">
    <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
    <nav class="breadcrumb" aria-label="Breadcrumb"><span class="breadcrumb-current">New workspace</span></nav>
</header>
<div class="page-scroll">
    <div class="page-narrow">
        <h1 class="settings-title">Create a workspace</h1>
        <p class="muted page-lead">Workspaces keep projects, issues, labels and members completely separate. You will be the admin of the new workspace and can invite others.</p>
        <form class="form-card" method="post" action="<?= url('workspaces') ?>">
            <?= csrf_field() ?>
            <div class="field">
                <label for="name">Workspace name</label>
                <input id="name" name="name" type="text" required minlength="2" maxlength="60" value="<?= e(old('name')) ?>" placeholder="e.g. Study group" autofocus>
            </div>
            <div class="form-actions">
                <a class="button button-ghost" href="<?= url('dashboard') ?>">Cancel</a>
                <button class="button button-primary" type="submit">Create workspace</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
