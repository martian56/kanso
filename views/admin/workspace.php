<?php

use Kanso\Support\Format;

?>
<?= $this->partial('admin-tabs', ['active' => 'workspaces', 'crumb' => $workspace->name]) ?>

<div class="page-scroll">
    <div class="page-content">
        <div class="page-intro page-intro-row">
            <span class="workspace-badge workspace-badge-lg" style="--workspace-hue: <?= $workspace->hue() ?>"><?= e($workspace->initial()) ?></span>
            <div>
                <h1><?= e($workspace->name) ?></h1>
                <p class="muted"><?= e($workspace->slug) ?> · created <?= e($workspace->createdAt->format('F j, Y')) ?> · read-only view</p>
            </div>
        </div>

        <section class="stats" aria-label="Workspace numbers">
            <div class="stat"><span class="stat-label">Members</span><span class="stat-value"><?= count($members) ?></span></div>
            <div class="stat"><span class="stat-label">Projects</span><span class="stat-value"><?= count($projects) ?></span></div>
            <div class="stat"><span class="stat-label">Issues</span><span class="stat-value"><?= $summary['total'] ?></span><span class="stat-hint"><?= $summary['open'] ?> open</span></div>
            <div class="stat"><span class="stat-label">Completion</span><span class="stat-value"><?= $summary['completion_rate'] ?><small>%</small></span></div>
            <div class="stat<?= $summary['overdue'] > 0 ? ' is-alert' : '' ?>"><span class="stat-label">Overdue</span><span class="stat-value"><?= $summary['overdue'] ?></span></div>
        </section>

        <div class="split">
            <section class="panel" aria-labelledby="ws-members">
                <header class="panel-header"><h2 id="ws-members">Members</h2></header>
                <ul class="compact-list">
<?php foreach ($members as $member): ?>
                    <li>
                        <?= $member->user->avatar(24) ?>
                        <span class="compact-main"><?= e($member->user->name) ?> <span class="muted"><?= e($member->user->email) ?></span></span>
                        <span class="role-badge role-<?= e($member->role->slug) ?>"><?= e($member->role->name) ?></span>
                    </li>
<?php endforeach; ?>
                </ul>
            </section>
            <section class="panel" aria-labelledby="ws-projects">
                <header class="panel-header"><h2 id="ws-projects">Projects</h2></header>
                <ul class="compact-list">
<?php foreach ($projects as $item): ?>
                    <li>
                        <span class="project-icon" style="--project-color: <?= e($item->color) ?>"><?= icon('box', 14) ?></span>
                        <span class="compact-main"><?= e($item->name) ?> <span class="muted"><?= e($item->identifier) ?></span></span>
                        <span class="progress-inline"><span class="progress-ring" style="--progress: <?= $item->progress() ?>"></span><?= $item->progress() ?>%</span>
                    </li>
<?php endforeach; ?>
<?php if ($projects === []): ?>
                    <li class="muted">No projects yet.</li>
<?php endif; ?>
                </ul>
            </section>
        </div>

        <section class="panel" aria-labelledby="ws-issues">
            <header class="panel-header"><h2 id="ws-issues">Latest issues</h2><span class="muted">50 most recently updated</span></header>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th scope="col">ID</th><th scope="col">Title</th><th scope="col">Status</th><th scope="col" class="hide-md">Priority</th><th scope="col" class="hide-md">Assignee</th><th scope="col">Due</th></tr></thead>
                    <tbody>
<?php foreach ($issues as $issue): ?>
                        <tr>
                            <td class="issue-id"><?= e($issue->identifier()) ?></td>
                            <td><?= e($issue->title) ?></td>
                            <td><span class="cell-priority"><span class="status-icon" style="--status-color: <?= e($issue->status->color) ?>"><?= icon($issue->status->icon(), 14) ?></span><?= e($issue->status->name) ?></span></td>
                            <td class="hide-md"><span class="cell-priority"><span class="priority-icon priority-<?= $issue->priority->id ?>"><?= icon($issue->priority->icon(), 14) ?></span><?= e($issue->priority->name) ?></span></td>
                            <td class="hide-md"><?= $issue->assigneeId !== null ? '<span class="cell-user">' . $issue->assigneeAvatar(18) . e($issue->assigneeName) . '</span>' : '<span class="muted">–</span>' ?></td>
                            <td><?= $issue->dueDate ? e(Format::dueLabel($issue->dueDate)) : '<span class="muted">–</span>' ?></td>
                        </tr>
<?php endforeach; ?>
<?php if ($issues === []): ?>
                        <tr><td colspan="6" class="table-empty">No issues in this workspace.</td></tr>
<?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
