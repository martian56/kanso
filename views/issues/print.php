<?php

use Kanso\Domain\Label;
use Kanso\Support\IssueFilter;

$scopeParts = [];

if ($project !== null) {
    $scopeParts[] = 'Project: ' . $project->name;
}

if ($filter->scope !== 'all') {
    $scopeParts[] = IssueFilter::SCOPES[$filter->scope];
}

if ($filter->createdFrom !== null || $filter->createdTo !== null) {
    $scopeParts[] = 'Created ' . ($filter->createdFrom ?? '…') . ' to ' . ($filter->createdTo ?? '…');
}

if ($filter->activeFilterCount() > 0) {
    $scopeParts[] = $filter->activeFilterCount() . ' filter(s) applied';
}
?>
<div class="sheet">
    <header class="sheet-header">
        <div>
            <div class="brand">◯ Kanso</div>
            <h1>Issue summary</h1>
            <p><?= e($scopeParts === [] ? 'All projects, all issues' : implode(' · ', $scopeParts)) ?></p>
        </div>
        <div class="sheet-meta">
            <div><?= e($user->name) ?></div>
            <div><?= e(date('F j, Y · H:i')) ?></div>
            <button type="button" class="print-button" data-print>Print</button>
        </div>
    </header>

    <section class="figures">
        <div><span><?= $summary['total'] ?></span>Issues</div>
        <div><span><?= $summary['open'] ?></span>Open</div>
        <div><span><?= $summary['completed'] ?></span>Completed</div>
        <div><span><?= $summary['completion_rate'] ?>%</span>Completion</div>
        <div><span><?= $summary['overdue'] ?></span>Overdue</div>
    </section>

    <section class="status-line">
<?php foreach ($byStatus as $row): ?>
        <span><i style="background: <?= e($row['color']) ?>"></i><?= e($row['name']) ?> <strong><?= (int) $row['total'] ?></strong></span>
<?php endforeach; ?>
    </section>

    <table>
        <thead>
            <tr><th>ID</th><th>Title</th><th>Project</th><th>Status</th><th>Priority</th><th>Labels</th><th>Due</th></tr>
        </thead>
        <tbody>
<?php foreach ($issues as $issue): ?>
            <tr class="<?= $issue->isOverdue() ? 'is-overdue' : '' ?>">
                <td class="mono"><?= e($issue->identifier()) ?></td>
                <td><?= e($issue->title) ?></td>
                <td><?= e($issue->projectName) ?></td>
                <td><?= e($issue->status->name) ?></td>
                <td><?= e($issue->priority->name) ?></td>
                <td><?= e(implode(', ', array_map(static fn (Label $label) => $label->name, $issue->labels()))) ?></td>
                <td><?= e($issue->dueDate?->format('M j, Y') ?? '') ?></td>
            </tr>
<?php endforeach; ?>
<?php if ($issues === []): ?>
            <tr><td colspan="7" class="empty">No issues match this selection.</td></tr>
<?php endif; ?>
        </tbody>
    </table>
</div>
