<?php $showProject = $project === null; ?>
<header class="page-header">
    <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
    <nav class="breadcrumb" aria-label="Breadcrumb">
<?php if ($project !== null): ?>
        <a href="<?= url('projects') ?>">Projects</a>
        <?= icon('chevron-right', 12, 'muted') ?>
        <span class="project-icon" style="--project-color: <?= e($project->color) ?>"><?= icon('box', 14) ?></span>
        <span class="breadcrumb-current"><?= e($project->name) ?></span>
        <span class="breadcrumb-key"><?= e($project->identifier) ?></span>
<?php else: ?>
        <span class="breadcrumb-current"><?= e($title) ?></span>
<?php endif; ?>
    </nav>
    <div class="page-header-actions">
<?php if ($project !== null && can('projects.manage')): ?>
        <a class="button button-ghost" href="<?= url('project/' . $project->identifier . '/edit') ?>"><?= icon('settings', 14) ?><span class="hide-sm">Project settings</span></a>
<?php endif; ?>
<?php if (can('issues.create') && $workspaceProjects !== []): ?>
        <a class="button button-ghost" href="<?= url('issues/new', ['project' => $project?->id]) ?>" data-open-new-issue><?= icon('plus', 14) ?>New issue</a>
<?php endif; ?>
    </div>
</header>

<?= $this->partial('issues-toolbar', get_defined_vars()) ?>

<section class="view-body" data-refresh-region aria-label="Issues">
<?php if ($issues === [] && $filter->view === 'list'): ?>
<?php if ($workspaceProjects === []): ?>
    <?= $this->partial('empty', ['icon' => 'box', 'heading' => 'Create your first project', 'text' => 'Issues live inside projects. Each project gets a short identifier, so its issues are numbered like KAN-1, KAN-2.', 'actionUrl' => url('projects/new'), 'actionLabel' => 'Create project']) ?>
<?php elseif ($filter->activeFilterCount() > 0 || $filter->scope !== 'all'): ?>
    <?= $this->partial('empty', ['icon' => 'filter', 'heading' => 'No matching issues', 'text' => 'No issues match the current scope and filters. Try removing a filter or switching to All issues.', 'actionUrl' => url($route, ['view' => $filter->view === 'list' ? null : $filter->view]), 'actionLabel' => 'Show all issues']) ?>
<?php else: ?>
    <?= $this->partial('empty', ['icon' => 'layers', 'heading' => 'No issues yet', 'text' => 'Issues are the tasks you plan and track. Create one to get started, or press C anywhere.', 'actionUrl' => can('issues.create') ? url('issues/new', ['project' => $project?->id]) : null, 'actionLabel' => 'Create issue', 'actionAttribute' => 'data-open-new-issue']) ?>
<?php endif; ?>
<?php elseif ($filter->view === 'board'): ?>
    <div class="board" data-board>
<?php foreach ($groups as $column): ?>
<?php $columnStatus = $column['meta']['status']; ?>
        <section class="board-column" data-status-id="<?= $columnStatus->id ?>" aria-label="<?= e($column['label']) ?>">
            <header class="board-column-header">
                <span class="status-icon" style="--status-color: <?= e($columnStatus->color) ?>"><?= icon($columnStatus->icon(), 14) ?></span>
                <h2><?= e($column['label']) ?></h2>
                <span class="count"><?= count($column['issues']) ?></span>
<?php if (can('issues.create')): ?>
                <a class="icon-button icon-button-sm" href="<?= url('issues/new', ['project' => $project?->id]) ?>" data-open-new-issue data-status="<?= $columnStatus->id ?>" aria-label="Add issue to <?= e($column['label']) ?>"><?= icon('plus', 14) ?></a>
<?php endif; ?>
            </header>
            <div class="board-column-body" data-dropzone>
<?php foreach ($column['issues'] as $issue): ?>
                <?= $this->partial('board-card', ['issue' => $issue, 'statuses' => $statuses, 'priorities' => $priorities]) ?>
<?php endforeach; ?>
            </div>
        </section>
<?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="issue-list">
<?php foreach ($groups as $group): ?>
        <section class="issue-group" aria-labelledby="group-<?= e($group['key']) ?>">
            <header class="group-header">
<?php if (isset($group['meta']['status'])): ?>
                <span class="status-icon" style="--status-color: <?= e($group['meta']['status']->color) ?>"><?= icon($group['meta']['status']->icon(), 14) ?></span>
<?php elseif (isset($group['meta']['icon'])): ?>
                <span class="priority-icon"><?= icon($group['meta']['icon'], 14) ?></span>
<?php elseif (array_key_exists('avatar', $group['meta'])): ?>
                <?= $group['meta']['avatar'] ?? '<span class="assignee-empty" style="--avatar-size: 16px">' . icon('user', 11) . '</span>' ?>
<?php elseif (isset($group['meta']['color'])): ?>
                <span class="project-icon" style="--project-color: <?= e($group['meta']['color']) ?>"><?= icon('box', 14) ?></span>
<?php endif; ?>
                <h2 id="group-<?= e($group['key']) ?>"><?= e($group['label']) ?></h2>
                <span class="count"><?= count($group['issues']) ?></span>
<?php if (can('issues.create')): ?>
                <a class="icon-button icon-button-sm group-add" href="<?= url('issues/new', ['project' => $project?->id]) ?>" data-open-new-issue<?= isset($group['meta']['status']) ? ' data-status="' . $group['meta']['status']->id . '"' : '' ?> aria-label="Add issue to <?= e($group['label']) ?>"><?= icon('plus', 14) ?></a>
<?php endif; ?>
            </header>
<?php foreach ($group['issues'] as $issue): ?>
            <?= $this->partial('issue-row', ['issue' => $issue, 'statuses' => $statuses, 'priorities' => $priorities, 'showProject' => $showProject]) ?>
<?php endforeach; ?>
        </section>
<?php endforeach; ?>
    </div>
<?php endif; ?>
</section>
