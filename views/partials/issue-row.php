<?php $showProject = $showProject ?? true; ?>
<div class="issue-row<?= $issue->status->isClosed() ? ' is-closed' : '' ?>" data-issue="<?= e($issue->identifier()) ?>">
    <?= $this->partial('priority-menu', ['issue' => $issue, 'priorities' => $priorities, 'lazy' => true]) ?>
    <span class="issue-id"><?= e($issue->identifier()) ?></span>
    <?= $this->partial('status-menu', ['issue' => $issue, 'statuses' => $statuses, 'lazy' => true]) ?>
    <a class="issue-title" href="<?= url('issue/' . $issue->identifier()) ?>">
<?php if ($issue->parentIdentifier !== null): ?>
        <span class="issue-parent"><?= e($issue->parentIdentifier) ?> ›</span>
<?php endif; ?>
        <span class="issue-title-text"><?= e($issue->title) ?></span>
    </a>
    <span class="issue-meta">
        <?= $this->partial('issue-meta', ['issue' => $issue, 'showProject' => $showProject]) ?>
        <?= $this->partial('assignee-menu', ['issue' => $issue, 'lazy' => true]) ?>
        <time class="issue-date" datetime="<?= e($issue->createdAt->format('c')) ?>" title="Created <?= e($issue->createdAt->format('M j, Y H:i')) ?>"><?= e(short_date($issue->createdAt)) ?></time>
    </span>
</div>
