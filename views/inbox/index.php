<?php

use Kanso\Support\Format;

$sectionIcons = ['overdue' => 'alert', 'today' => 'clock', 'soon' => 'calendar'];
?>
<div class="inbox">
    <section class="inbox-list" aria-label="Notifications">
        <header class="page-header">
            <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
            <nav class="breadcrumb" aria-label="Breadcrumb"><span class="breadcrumb-current">Inbox</span></nav>
            <span class="count-pill"><?= $total ?></span>
        </header>
<?php if ($total === 0): ?>
        <p class="panel-empty inbox-zero"><?= icon('check', 15) ?>You're all caught up. Deadline reminders will appear here.</p>
<?php endif; ?>
<?php foreach ($sections as $section): ?>
<?php if ($section['issues'] !== []): ?>
        <h2 class="inbox-heading"><?= icon($sectionIcons[$section['key']], 13) ?><?= e($section['label']) ?></h2>
        <ul class="notification-list">
<?php foreach ($section['issues'] as $issue): ?>
<?php $isSelected = $selected !== null && $selected->id === $issue->id; ?>
            <li>
                <a class="notification<?= $isSelected ? ' is-selected' : '' ?>" href="<?= url('inbox', ['issue' => $issue->identifier()]) ?>"<?= $isSelected ? ' aria-current="true"' : '' ?>>
                    <span class="notification-icon is-<?= e($section['key']) ?>"><?= icon($sectionIcons[$section['key']], 14) ?></span>
                    <span class="notification-text">
                        <span class="notification-title"><?= e($issue->identifier()) ?> <?= e($issue->title) ?></span>
                        <span class="notification-sub"><?= $section['key'] === 'overdue' ? 'Was due ' . e(strtolower(Format::dueLabel($issue->dueDate))) : 'Due ' . e(strtolower(Format::dueLabel($issue->dueDate))) ?> · <?= e($issue->projectName) ?></span>
                    </span>
                    <span class="status-icon" style="--status-color: <?= e($issue->status->color) ?>"><?= icon($issue->status->icon(), 14) ?></span>
                </a>
            </li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
<?php endforeach; ?>
    </section>

    <section class="inbox-preview" aria-label="Notification details">
<?php if ($selected === null): ?>
        <div class="empty-state">
            <div class="empty-illustration"><?= icon('inbox', 56) ?></div>
            <p class="muted">No notification selected</p>
        </div>
<?php else: ?>
        <div class="preview">
            <div class="preview-meta">
                <span class="project-icon" style="--project-color: <?= e($selected->projectColor) ?>"><?= icon('box', 14) ?></span>
                <?= e($selected->projectName) ?> · <?= e($selected->identifier()) ?>
            </div>
            <h1 class="preview-title"><?= e($selected->title) ?></h1>
            <div class="preview-properties">
                <?= $this->partial('status-menu', ['issue' => $selected, 'statuses' => $statuses, 'showLabel' => true]) ?>
                <?= $this->partial('priority-menu', ['issue' => $selected, 'priorities' => $priorities, 'showLabel' => true]) ?>
                <?= $this->partial('issue-meta', ['issue' => $selected, 'showProject' => false]) ?>
            </div>
            <div class="preview-description"><?= $selected->description !== null ? rich_text($selected->description) : '<span class="muted">No description.</span>' ?></div>
            <a class="button" href="<?= url('issue/' . $selected->identifier()) ?>">Open issue<?= icon('arrow-right', 14) ?></a>
        </div>
<?php endif; ?>
    </section>
</div>
