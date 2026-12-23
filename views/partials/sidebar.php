<?php
$navItem = static function (string $route, string $label, string $iconName, bool $active, ?int $badge = null, string $keys = ''): string {
    $badgeHtml = $badge ? '<span class="nav-badge">' . $badge . '</span>' : '';
    $title = $keys !== '' ? ' data-tooltip="' . e($label) . '" data-keys="' . e($keys) . '"' : '';

    return '<a class="nav-item' . ($active ? ' is-active' : '') . '" href="' . e($route) . '"' . ($active ? ' aria-current="page"' : '') . $title . '>'
        . icon($iconName, 16) . '<span>' . e($label) . '</span>' . $badgeHtml . '</a>';
};
?>
<aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <div class="sidebar-top">
        <details class="menu workspace-menu">
            <summary class="workspace-button">
<?php if ($currentWorkspace !== null): ?>
                <span class="workspace-badge" style="--workspace-hue: <?= $currentWorkspace->hue() ?>"><?= e($currentWorkspace->initial()) ?></span>
                <span class="workspace-name"><?= e($currentWorkspace->name) ?></span>
<?php else: ?>
                <span class="workspace-badge"><?= icon('plus', 12) ?></span>
                <span class="workspace-name">No workspace</span>
<?php endif; ?>
                <?= icon('chevron-down', 12, 'muted') ?>
            </summary>
            <div class="menu-panel" role="menu">
                <div class="menu-heading"><?= e($user->email) ?></div>
<?php foreach ($userWorkspaces as $option): ?>
                <form method="post" action="<?= url('workspace/switch') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="workspace_id" value="<?= $option->id ?>">
                    <button class="menu-item<?= $currentWorkspace && $currentWorkspace->id === $option->id ? ' is-selected' : '' ?>" type="submit" role="menuitemradio" aria-checked="<?= $currentWorkspace && $currentWorkspace->id === $option->id ? 'true' : 'false' ?>">
                        <span class="workspace-badge workspace-badge-sm" style="--workspace-hue: <?= $option->hue() ?>"><?= e($option->initial()) ?></span>
                        <span class="menu-item-label"><?= e($option->name) ?></span>
                        <span class="menu-meta"><?= e($option->role?->name ?? '') ?></span>
                        <?= icon('check', 14, 'menu-check') ?>
                    </button>
                </form>
<?php endforeach; ?>
                <a class="menu-item" href="<?= url('workspaces/new') ?>" role="menuitem"><?= icon('plus', 14) ?>Create workspace</a>
                <div class="menu-separator"></div>
<?php if (can('workspace.manage')): ?>
                <a class="menu-item" href="<?= url('workspace/settings') ?>" role="menuitem"><?= icon('settings', 14) ?>Workspace settings</a>
<?php endif; ?>
<?php if ($currentWorkspace !== null): ?>
                <a class="menu-item" href="<?= url('members') ?>" role="menuitem"><?= icon('users', 14) ?><?= can('members.manage') ? 'Invite and manage members' : 'Members' ?><kbd>G M</kbd></a>
<?php endif; ?>
                <a class="menu-item" href="<?= url('settings') ?>" role="menuitem"><?= icon('user', 14) ?>Account settings<kbd>G S</kbd></a>
<?php if ($user->isSuperadmin): ?>
                <a class="menu-item" href="<?= url('admin') ?>" role="menuitem"><?= icon('shield', 14) ?>Platform admin<kbd>G A</kbd></a>
<?php endif; ?>
                <div class="menu-separator"></div>
                <form method="post" action="<?= url('logout') ?>">
                    <?= csrf_field() ?>
                    <button class="menu-item" type="submit" role="menuitem"><?= icon('log-out', 14) ?>Log out</button>
                </form>
            </div>
        </details>
        <div class="sidebar-actions">
            <button class="icon-button" type="button" data-open-palette aria-label="Search and commands" data-tooltip="Search" data-keys="Ctrl K"><?= icon('search', 15) ?></button>
<?php if (can('issues.create') && $workspaceProjects !== []): ?>
            <a class="icon-button is-raised" href="<?= url('issues/new') ?>" data-open-new-issue aria-label="Create new issue" data-tooltip="Create new issue" data-keys="C"><?= icon('compose', 15) ?></a>
<?php endif; ?>
        </div>
    </div>

    <nav class="sidebar-nav">
<?php if ($currentWorkspace !== null): ?>
        <div class="nav-group">
            <?= $navItem(url('inbox'), 'Inbox', 'inbox', is_route('inbox'), $inboxCount, 'G I') ?>
            <?= $navItem(url('my-issues'), 'My issues', 'target', is_route('my-issues'), null, 'G Y') ?>
            <?= $navItem(url('dashboard'), 'Dashboard', 'grid', is_route('dashboard'), null, 'G D') ?>
        </div>

        <div class="nav-group">
            <div class="nav-heading">Workspace</div>
            <?= $navItem(url('issues'), 'All issues', 'layers', is_route('issues'), null, 'G E') ?>
<?php if (can('insights.view')): ?>
            <?= $navItem(url('insights'), 'Insights', 'chart', is_route('insights'), null, 'G N') ?>
<?php endif; ?>
            <?= $navItem(url('projects'), 'Projects', 'box', is_route('projects'), null, 'G P') ?>
            <?= $navItem(url('labels'), 'Labels', 'tag', is_route('labels'), null, 'G L') ?>
            <?= $navItem(url('members'), 'Members', 'users', is_route('members'), null, 'G M') ?>
        </div>

        <div class="nav-group">
            <div class="nav-heading">
                <span>Your projects</span>
<?php if (can('projects.manage')): ?>
                <a class="nav-heading-action" href="<?= url('projects/new') ?>" aria-label="Create project"><?= icon('plus', 14) ?></a>
<?php endif; ?>
            </div>
<?php foreach ($workspaceProjects as $sidebarProject): ?>
<?php $projectActive = is_route('project/' . $sidebarProject->identifier); ?>
            <a class="nav-item<?= $projectActive ? ' is-active' : '' ?>" href="<?= url('project/' . $sidebarProject->identifier) ?>"<?= $projectActive ? ' aria-current="page"' : '' ?>>
                <span class="project-icon" style="--project-color: <?= e($sidebarProject->color) ?>"><?= icon('box', 14) ?></span>
                <span class="nav-label"><?= e($sidebarProject->name) ?></span>
<?php if ($sidebarProject->openCount > 0): ?>
                <span class="nav-count"><?= $sidebarProject->openCount ?></span>
<?php endif; ?>
            </a>
<?php endforeach; ?>
<?php if ($workspaceProjects === []): ?>
            <p class="nav-empty">No projects yet.</p>
<?php endif; ?>
        </div>
<?php endif; ?>

<?php if ($user->isSuperadmin): ?>
        <div class="nav-group">
            <div class="nav-heading">Platform</div>
            <?= $navItem(url('admin'), 'Admin', 'shield', is_route('admin'), null, 'G A') ?>
        </div>
<?php endif; ?>
    </nav>

    <a class="sidebar-user" href="<?= url('settings') ?>">
        <?= $user->avatar(24) ?>
        <span class="sidebar-user-text">
            <span class="sidebar-user-name"><?= e($user->name) ?></span>
            <span class="sidebar-user-role"><?= e($currentWorkspace?->role?->name ?? 'No workspace') ?><?= $user->isSuperadmin ? ' · Superadmin' : '' ?></span>
        </span>
    </a>
</aside>
