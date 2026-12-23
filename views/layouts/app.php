<?php

use Kanso\Domain\Project;
use Kanso\Support\Icon;

$pageTitle = isset($title) ? $title . ' · Kanso' : 'Kanso';
$charts = $charts ?? false;
$clientData = [
    'csrf' => csrf_token(),
    'canCreate' => can('issues.create'),
    'projects' => array_map(static fn (Project $project) => [
        'name' => $project->name,
        'identifier' => $project->identifier,
        'color' => $project->color,
        'url' => url('project/' . $project->identifier),
    ], $workspaceProjects),
    'links' => array_values(array_filter([
        ['label' => 'Go to dashboard', 'url' => url('dashboard'), 'icon' => 'grid', 'keys' => 'G D'],
        ['label' => 'Go to inbox', 'url' => url('inbox'), 'icon' => 'inbox', 'keys' => 'G I'],
        ['label' => 'Go to my issues', 'url' => url('my-issues'), 'icon' => 'target', 'keys' => 'G Y'],
        ['label' => 'Go to all issues', 'url' => url('issues'), 'icon' => 'layers', 'keys' => 'G E'],
        ['label' => 'Go to board', 'url' => url('issues', ['view' => 'board']), 'icon' => 'columns', 'keys' => 'G B'],
        can('insights.view') ? ['label' => 'Go to insights', 'url' => url('insights'), 'icon' => 'chart', 'keys' => 'G N'] : null,
        ['label' => 'Go to projects', 'url' => url('projects'), 'icon' => 'box', 'keys' => 'G P'],
        ['label' => 'Go to labels', 'url' => url('labels'), 'icon' => 'tag', 'keys' => 'G L'],
        ['label' => can('members.manage') ? 'Invite members' : 'View members', 'url' => url('members'), 'icon' => 'users', 'keys' => 'G M'],
        ['label' => 'Create workspace', 'url' => url('workspaces/new'), 'icon' => 'plus', 'keys' => ''],
        ['label' => 'Open settings', 'url' => url('settings'), 'icon' => 'settings', 'keys' => 'G S'],
        can('projects.manage') ? ['label' => 'Create new project', 'url' => url('projects/new'), 'icon' => 'plus', 'keys' => ''] : null,
        can('export.data') ? ['label' => 'Export issues to CSV', 'url' => url('issues/export'), 'icon' => 'download', 'keys' => ''] : null,
        can('export.data') ? ['label' => 'Print issue summary', 'url' => url('issues/print'), 'icon' => 'printer', 'keys' => ''] : null,
        $user->isSuperadmin ? ['label' => 'Open platform admin', 'url' => url('admin'), 'icon' => 'shield', 'keys' => 'G A'] : null,
    ])),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#08080a">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://rsms.me">
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <link rel="stylesheet" href="<?= asset('css/kanso.css') ?>">
</head>
<body>
<?= Icon::sprite() ?>
<a class="skip-link" href="#main">Skip to content</a>
<div class="shell">
<?= $this->partial('sidebar', get_defined_vars()) ?>
    <div class="sidebar-scrim" data-sidebar-close hidden></div>
    <main class="main" id="main" tabindex="-1">
<?= $content ?>
    </main>
</div>
<?php if (can('issues.create') && $workspaceProjects !== []): ?>
<?= $this->partial('new-issue-dialog', get_defined_vars()) ?>
<?php endif; ?>
<?php if (can('issues.update')): ?>
<?= $this->partial('menu-templates', ['statuses' => $statuses, 'priorities' => $priorities, 'members' => $workspaceMembers]) ?>
<?php endif; ?>
<?= $this->partial('palette') ?>
<?= $this->partial('flash') ?>
<script type="application/json" id="kanso-data"><?= json_encode($clientData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<?php if ($charts): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<?php endif; ?>
<script src="<?= asset('js/components.js') ?>"></script>
<script src="<?= asset('js/kanso.js') ?>"></script>
<?php if ($charts): ?>
<script src="<?= asset('js/charts.js') ?>"></script>
<?php endif; ?>
</body>
</html>
