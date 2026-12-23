<header class="page-header">
    <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <span class="breadcrumb-icon"><?= icon('shield', 14) ?></span>
        <span class="breadcrumb-current">Platform admin</span>
<?php if (!empty($crumb)): ?>
        <?= icon('chevron-right', 12, 'muted') ?>
        <span class="breadcrumb-title"><?= e($crumb) ?></span>
<?php endif; ?>
    </nav>
</header>
<div class="toolbar">
    <nav class="tabs" aria-label="Admin sections">
<?php foreach (['overview' => ['admin', 'Overview'], 'users' => ['admin/users', 'Users'], 'workspaces' => ['admin/workspaces', 'Workspaces'], 'roles' => ['admin/roles', 'Roles & permissions']] as $key => [$route, $label]): ?>
        <a class="tab<?= $active === $key ? ' is-active' : '' ?>" href="<?= url($route) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
    </nav>
</div>
