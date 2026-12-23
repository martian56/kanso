<?php

use Kanso\Support\Format;

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$maxWeekly = max(1, ...array_column($weekly, 'total'));
$totalOpenStatuses = array_sum(array_map('intval', array_column($statusCounts, 'total')));
$canUpdate = can('issues.update');
?>
<header class="page-header">
    <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
    <nav class="breadcrumb" aria-label="Breadcrumb"><span class="breadcrumb-current">Dashboard</span></nav>
    <div class="page-header-actions">
<?php if (can('export.data')): ?>
        <a class="button button-ghost" href="<?= url('issues/print') ?>" target="_blank" rel="noopener"><?= icon('printer', 14) ?><span class="hide-sm">Print summary</span></a>
<?php endif; ?>
<?php if (can('issues.create')): ?>
        <a class="button button-ghost" href="<?= url('issues/new') ?>" data-open-new-issue><?= icon('plus', 14) ?>New issue</a>
<?php endif; ?>
    </div>
</header>

<div class="page-scroll">
    <div class="page-content">
        <div class="page-intro">
            <h1><?= e($greeting) ?>, <?= e($user->firstName()) ?></h1>
            <p class="muted"><?= e(date('l, F j')) ?> · <?= $summary['open'] ?> open <?= $summary['open'] === 1 ? 'issue' : 'issues' ?><?= $summary['overdue'] > 0 ? ', ' . $summary['overdue'] . ' overdue' : '' ?></p>
        </div>

        <section class="stats" aria-label="Key numbers">
            <a class="stat" href="<?= url('issues', ['scope' => 'active']) ?>">
                <span class="stat-label">Open</span>
                <span class="stat-value"><?= $summary['open'] ?></span>
                <span class="stat-hint"><?= $summary['in_progress'] ?> in progress</span>
            </a>
            <a class="stat" href="<?= url('issues', ['status' => '5']) ?>">
                <span class="stat-label">Completed</span>
                <span class="stat-value"><?= $summary['completed'] ?></span>
                <span class="stat-hint"><?= $summary['completion_rate'] ?>% completion rate</span>
            </a>
            <a class="stat<?= $summary['overdue'] > 0 ? ' is-alert' : '' ?>" href="<?= url('issues', ['due' => 'overdue']) ?>">
                <span class="stat-label">Overdue</span>
                <span class="stat-value"><?= $summary['overdue'] ?></span>
                <span class="stat-hint"><?= $summary['overdue'] > 0 ? 'Needs attention' : 'All on schedule' ?></span>
            </a>
            <div class="stat">
                <span class="stat-label">Average cycle time</span>
                <span class="stat-value"><?= $summary['avg_cycle_days'] !== null ? e($summary['avg_cycle_days']) . '<small>d</small>' : '–' ?></span>
                <span class="stat-hint">From creation to done</span>
            </div>
            <div class="stat">
                <span class="stat-label">Done this week</span>
                <div class="sparkbars" role="img" aria-label="Issues completed per day over the last 7 days">
<?php foreach ($weekly as $day): ?>
                    <span class="sparkbar" style="--h: <?= round($day['total'] / $maxWeekly * 100) ?>%" title="<?= e($day['label']) ?>: <?= $day['total'] ?>"></span>
<?php endforeach; ?>
                </div>
                <span class="stat-hint"><?= array_sum(array_column($weekly, 'total')) ?> in the last 7 days</span>
            </div>
        </section>

        <section class="panel" aria-labelledby="status-heading">
            <header class="panel-header">
                <h2 id="status-heading">Issues by status</h2>
                <span class="muted"><?= $totalOpenStatuses ?> total</span>
            </header>
            <div class="status-bar" role="img" aria-label="Distribution of issues by status">
<?php foreach ($statusCounts as $row): ?>
<?php if ((int) $row['total'] > 0): ?>
                <span style="--w: <?= round((int) $row['total'] / max(1, $totalOpenStatuses) * 100, 2) ?>%; --c: <?= e($row['color']) ?>" title="<?= e($row['name']) ?>: <?= (int) $row['total'] ?>"></span>
<?php endif; ?>
<?php endforeach; ?>
            </div>
            <div class="status-counts">
<?php foreach ($statusCounts as $row): ?>
<?php $statusObject = $statuses[(int) $row['id']]; ?>
                <a class="status-count" href="<?= url('issues', ['status' => (string) $row['id']]) ?>">
                    <span class="status-icon" style="--status-color: <?= e($row['color']) ?>"><?= icon($statusObject->icon(), 14) ?></span>
                    <span><?= e($row['name']) ?></span>
                    <strong><?= (int) $row['total'] ?></strong>
                </a>
<?php endforeach; ?>
            </div>
        </section>

        <div class="split">
            <section class="panel" aria-labelledby="overdue-heading">
                <header class="panel-header">
                    <h2 id="overdue-heading">Overdue</h2>
                    <a class="link-muted" href="<?= url('issues', ['due' => 'overdue']) ?>">View all</a>
                </header>
<?php if ($overdue === []): ?>
                <p class="panel-empty"><?= icon('check', 15) ?>Nothing overdue. Nice work.</p>
<?php else: ?>
                <ul class="compact-list">
<?php foreach ($overdue as $issue): ?>
                    <li>
                        <span class="status-icon" style="--status-color: <?= e($issue->status->color) ?>"><?= icon($issue->status->icon(), 14) ?></span>
                        <span class="issue-id"><?= e($issue->identifier()) ?></span>
                        <a href="<?= url('issue/' . $issue->identifier()) ?>"><?= e($issue->title) ?></a>
                        <span class="chip chip-due is-overdue"><?= icon('alert', 12) ?><?= e(Format::dueLabel($issue->dueDate)) ?></span>
                    </li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
            </section>

            <section class="panel" aria-labelledby="upcoming-heading">
                <header class="panel-header">
                    <h2 id="upcoming-heading">Due in the next 7 days</h2>
                    <a class="link-muted" href="<?= url('issues', ['due' => 'week']) ?>">View all</a>
                </header>
<?php if ($upcoming === []): ?>
                <p class="panel-empty"><?= icon('calendar', 15) ?>No upcoming deadlines this week.</p>
<?php else: ?>
                <ul class="compact-list">
<?php foreach ($upcoming as $issue): ?>
                    <li>
                        <span class="status-icon" style="--status-color: <?= e($issue->status->color) ?>"><?= icon($issue->status->icon(), 14) ?></span>
                        <span class="issue-id"><?= e($issue->identifier()) ?></span>
                        <a href="<?= url('issue/' . $issue->identifier()) ?>"><?= e($issue->title) ?></a>
                        <span class="chip chip-due is-<?= e($issue->dueState() ?? 'later') ?>"><?= icon('calendar', 12) ?><?= e(Format::dueLabel($issue->dueDate)) ?></span>
                    </li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
            </section>
        </div>

        <section class="panel" aria-labelledby="summary-heading">
            <header class="panel-header">
                <h2 id="summary-heading">Task summary</h2>
                <span class="muted"><?= count($issues) ?> shown</span>
            </header>
            <form class="summary-filters" method="get" action="/">
                <input type="hidden" name="r" value="dashboard">
                <label class="field-inline">
                    <span class="visually-hidden">Search</span>
                    <input type="search" name="q" value="<?= e($filter->search) ?>" placeholder="Search tasks">
                </label>
                <label class="field-inline">
                    <span class="visually-hidden">Project</span>
                    <select name="project" aria-label="Project" data-trigger="chip-button">
                        <option value="">All projects</option>
<?php foreach ($workspaceProjects as $option): ?>
                        <option value="<?= e($option->identifier) ?>"<?= $selectedProject?->id === $option->id ? ' selected' : '' ?>><?= e($option->name) ?></option>
<?php endforeach; ?>
                    </select>
                </label>
                <label class="field-inline">
                    <span class="visually-hidden">Status</span>
                    <select name="status" aria-label="Status" data-trigger="chip-button">
                        <option value="">All statuses</option>
<?php foreach ($statuses as $status): ?>
                        <option value="<?= $status->id ?>"<?= $filter->statusIds === [$status->id] ? ' selected' : '' ?>><?= e($status->name) ?></option>
<?php endforeach; ?>
                    </select>
                </label>
                <label class="field-inline">
                    <span class="visually-hidden">Priority</span>
                    <select name="priority" aria-label="Priority" data-trigger="chip-button">
                        <option value="">All priorities</option>
<?php foreach ($priorities as $priority): ?>
                        <option value="<?= $priority->id ?>"<?= $filter->priorityIds === [$priority->id] ? ' selected' : '' ?>><?= e($priority->name) ?></option>
<?php endforeach; ?>
                    </select>
                </label>
                <label class="field-inline">
                    <span class="visually-hidden">Label</span>
                    <select name="label" aria-label="Label" data-trigger="chip-button">
                        <option value="">All labels</option>
<?php foreach ($workspaceLabels as $label): ?>
                        <option value="<?= $label->id ?>"<?= $filter->labelIds === [$label->id] ? ' selected' : '' ?>><?= e($label->name) ?></option>
<?php endforeach; ?>
                    </select>
                </label>
                <button class="button" type="submit">Filter</button>
<?php if ($filter->activeFilterCount() > 0 || $selectedProject !== null): ?>
                <a class="button button-ghost" href="<?= url('dashboard') ?>">Reset</a>
<?php endif; ?>
            </form>
            <div class="table-wrap">
                <table class="data-table data-table-stack">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Title</th>
                            <th scope="col" class="hide-md">Project</th>
                            <th scope="col">Priority</th>
                            <th scope="col" class="hide-md">Labels</th>
                            <th scope="col">Due</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
<?php foreach ($issues as $issue): ?>
                        <tr>
                            <td class="issue-id"><?= e($issue->identifier()) ?></td>
                            <td class="cell-title"><a class="table-link" href="<?= url('issue/' . $issue->identifier()) ?>"><?= e($issue->title) ?></a></td>
                            <td class="hide-md"><span class="cell-project"><span class="project-icon" style="--project-color: <?= e($issue->projectColor) ?>"><?= icon('box', 12) ?></span><?= e($issue->projectName) ?></span></td>
                            <td><span class="cell-priority"><span class="priority-icon priority-<?= $issue->priority->id ?>"><?= icon($issue->priority->icon(), 14) ?></span><?= e($issue->priority->name) ?></span></td>
                            <td class="hide-md">
<?php foreach ($issue->labels() as $label): ?>
                                <span class="chip"><span class="dot" style="--dot: <?= e($label->color) ?>"></span><?= e($label->name) ?></span>
<?php endforeach; ?>
                            </td>
                            <td class="cell-due"><?= $issue->dueDate ? '<span class="chip chip-due' . ($issue->dueState() ? ' is-' . e($issue->dueState()) : '') . '">' . e(Format::dueLabel($issue->dueDate)) . '</span>' : '<span class="muted">–</span>' ?></td>
                            <td>
<?php if ($canUpdate): ?>
                                <form class="status-form" method="post" action="<?= url('dashboard/status') ?>" data-remote data-auto-submit>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="issue_id" value="<?= $issue->id ?>">
                                    <select name="status_id" aria-label="Status of <?= e($issue->identifier()) ?>" data-trigger="chip-button" data-search="Change status...">
<?php foreach ($statuses as $status): ?>
                                        <option value="<?= $status->id ?>"<?= option_html(status_html($status)) ?><?= $status->id === $issue->status->id ? ' selected' : '' ?>><?= e($status->name) ?></option>
<?php endforeach; ?>
                                    </select>
                                    <noscript><button class="button button-sm" type="submit">Save</button></noscript>
                                </form>
<?php else: ?>
                                <span class="cell-priority"><span class="status-icon" style="--status-color: <?= e($issue->status->color) ?>"><?= icon($issue->status->icon(), 14) ?></span><?= e($issue->status->name) ?></span>
<?php endif; ?>
                            </td>
                        </tr>
<?php endforeach; ?>
<?php if ($issues === []): ?>
                        <tr><td colspan="7" class="table-empty">No tasks match these filters.</td></tr>
<?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel" aria-labelledby="recent-heading">
            <header class="panel-header"><h2 id="recent-heading">Recent activity</h2></header>
<?php if ($recent === []): ?>
            <p class="panel-empty"><?= icon('clock', 15) ?>Activity on your issues will show up here.</p>
<?php else: ?>
            <ol class="activity-feed">
<?php foreach ($recent as $activity): ?>
                <li>
                    <span class="timeline-icon"><?= icon($activity->icon(), 12) ?></span>
                    <span><strong><?= e($activity->actorName) ?></strong> <?= e($activity->summary()) ?> on <a href="<?= url('issue/' . $activity->issueIdentifier) ?>"><?= e($activity->issueIdentifier) ?> <?= e(mb_strimwidth((string) $activity->issueTitle, 0, 60, '…')) ?></a></span>
                    <time class="muted" datetime="<?= e($activity->createdAt->format('c')) ?>"><?= e(relative_time($activity->createdAt)) ?></time>
                </li>
<?php endforeach; ?>
            </ol>
<?php endif; ?>
        </section>
    </div>
</div>
