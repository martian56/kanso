<?php
$defaultProjectId = isset($project) && $project !== null ? $project->id : (isset($issue) ? $issue->projectId : 0);
?>
<dialog class="modal new-issue" id="new-issue-dialog" aria-labelledby="new-issue-heading">
    <form method="post" action="<?= url('issues') ?>" class="new-issue-form" data-new-issue-form>
        <?= csrf_field() ?>
        <input type="hidden" name="parent_id" value="">
        <header class="modal-header">
            <select name="project_id" aria-label="Project" data-trigger="chip-button" data-search="Move to project...">
<?php foreach ($workspaceProjects as $option): ?>
                <option value="<?= $option->id ?>"<?= option_html(project_html($option)) ?> data-label="<?= e($option->identifier) ?>"<?= $defaultProjectId === $option->id ? ' selected' : '' ?>><?= e($option->name) ?></option>
<?php endforeach; ?>
            </select>
            <?= icon('chevron-right', 12, 'muted') ?>
            <h2 id="new-issue-heading" class="modal-title">New issue</h2>
            <span class="modal-parent" data-parent-label hidden></span>
            <button class="icon-button modal-close" type="button" data-close-dialog aria-label="Close"><?= icon('x', 15) ?></button>
        </header>

        <div class="modal-body">
            <label class="visually-hidden" for="new-issue-title">Issue title</label>
            <input class="title-input" id="new-issue-title" name="title" type="text" placeholder="Issue title" maxlength="200" required autocomplete="off">
            <label class="visually-hidden" for="new-issue-description">Description</label>
            <textarea class="description-input" id="new-issue-description" name="description" placeholder="Add description..." rows="3" maxlength="10000"></textarea>
        </div>

        <div class="modal-properties">
            <select name="status_id" aria-label="Status" data-trigger="chip-button" data-search="Change status...">
<?php foreach ($statuses as $status): ?>
                <option value="<?= $status->id ?>"<?= option_html(status_html($status)) ?><?= $status->name === 'Todo' ? ' selected' : '' ?>><?= e($status->name) ?></option>
<?php endforeach; ?>
            </select>
            <select name="priority_id" aria-label="Priority" data-trigger="chip-button">
<?php foreach ($priorities as $priority): ?>
                <option value="<?= $priority->id ?>"<?= option_html(priority_html($priority)) ?><?= $priority->isNone() ? ' data-label="Priority" selected' : '' ?>><?= e($priority->name) ?></option>
<?php endforeach; ?>
            </select>
            <select name="assignee_id" aria-label="Assignee" data-trigger="chip-button" data-search="Assign to...">
                <option value="0"<?= option_html('<span class="assignee-empty" style="--avatar-size: 16px">' . icon('user', 11) . '</span>') ?> data-label="Assignee">No assignee</option>
<?php foreach ($workspaceMembers as $member): ?>
                <option value="<?= $member->user->id ?>"<?= option_html($member->user->avatar(16)) ?>><?= e($member->user->name) ?></option>
<?php endforeach; ?>
            </select>
<?php if ($workspaceLabels !== []): ?>
            <details class="menu label-picker">
                <summary class="chip-button"><?= icon('tag', 13) ?><span data-label-summary>Labels</span></summary>
                <div class="menu-panel">
                    <div class="menu-search">
                        <input type="text" placeholder="Add labels..." aria-label="Filter labels" data-menu-filter autocomplete="off">
                        <kbd>L</kbd>
                    </div>
<?php foreach ($workspaceLabels as $label): ?>
                    <label class="menu-item menu-check-item">
                        <input type="checkbox" name="label_ids[]" value="<?= $label->id ?>" data-label-name="<?= e($label->name) ?>">
                        <span class="dot" style="--dot: <?= e($label->color) ?>"></span>
                        <span class="menu-item-label"><?= e($label->name) ?></span>
                    </label>
<?php endforeach; ?>
                </div>
            </details>
<?php endif; ?>
            <input type="date" name="due_date" aria-label="Due date" data-trigger="chip-button" data-placeholder="Due date">
        </div>

        <footer class="modal-footer">
            <span class="form-error" data-form-error role="alert"></span>
            <label class="switch">
                <input type="checkbox" name="create_more" value="1" data-create-more>
                <span class="switch-track" aria-hidden="true"></span>
                Create more
            </label>
            <button class="button button-primary" type="submit">Create issue</button>
        </footer>
    </form>
</dialog>
