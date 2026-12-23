<header class="page-header">
    <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
    <nav class="breadcrumb" aria-label="Breadcrumb"><span class="breadcrumb-current">Workspace settings</span></nav>
</header>

<div class="page-scroll">
    <div class="page-narrow settings">
        <h1 class="settings-title">Workspace</h1>

        <form class="settings-card" method="post" action="<?= url('workspace/settings') ?>">
            <?= csrf_field() ?>
            <div class="settings-row">
                <div class="settings-row-text"><span class="settings-label">Logo</span><span class="settings-description">Generated from the workspace name</span></div>
                <span class="workspace-badge workspace-badge-lg" style="--workspace-hue: <?= $currentWorkspace->hue() ?>"><?= e($currentWorkspace->initial()) ?></span>
            </div>
            <div class="settings-row">
                <label class="settings-row-text" for="name"><span class="settings-label">Name</span></label>
                <input id="name" name="name" type="text" minlength="2" maxlength="60" required value="<?= e(old('name', $currentWorkspace->name)) ?>">
            </div>
            <div class="settings-row">
                <div class="settings-row-text"><span class="settings-label">URL key</span><span class="settings-description">Unique identifier of the workspace</span></div>
                <code><?= e($currentWorkspace->slug) ?></code>
            </div>
            <div class="settings-row settings-row-end">
                <button class="button button-primary" type="submit">Save</button>
            </div>
        </form>

        <section class="danger-zone" aria-labelledby="delete-heading">
            <h2 id="delete-heading">Delete workspace</h2>
            <p class="muted">This permanently deletes <?= e($currentWorkspace->name) ?> with all of its projects, issues, labels, comments and memberships. Type <strong><?= e($currentWorkspace->name) ?></strong> to confirm.</p>
            <form class="inline-form" method="post" action="<?= url('workspace/delete') ?>">
                <?= csrf_field() ?>
                <label class="visually-hidden" for="confirm">Type the workspace name to confirm</label>
                <input id="confirm" name="confirm" type="text" maxlength="60" autocomplete="off" placeholder="<?= e($currentWorkspace->name) ?>" required>
                <button class="button button-danger" type="submit">Delete workspace</button>
            </form>
        </section>
    </div>
</div>
