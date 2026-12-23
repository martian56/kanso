<article class="board-card" data-issue="<?= e($issue->identifier()) ?>" data-update-url="<?= url('issue/' . $issue->identifier()) ?>"<?= can('issues.update') ? ' draggable="true"' : '' ?>>
    <div class="board-card-top">
        <span class="issue-id"><?= e($issue->identifier()) ?></span>
        <?= $this->partial('assignee-menu', ['issue' => $issue, 'lazy' => true]) ?>
    </div>
    <div class="board-card-title">
        <?= $this->partial('status-menu', ['issue' => $issue, 'statuses' => $statuses, 'lazy' => true]) ?>
        <a href="<?= url('issue/' . $issue->identifier()) ?>"><?= e($issue->title) ?></a>
    </div>
    <div class="board-card-meta">
        <?= $this->partial('priority-menu', ['issue' => $issue, 'priorities' => $priorities, 'lazy' => true]) ?>
        <?= $this->partial('issue-meta', ['issue' => $issue, 'showProject' => false]) ?>
    </div>
    <div class="board-card-footer">Created <?= e(short_date($issue->createdAt)) ?></div>
</article>
