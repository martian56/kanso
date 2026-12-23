<header class="page-header">
    <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= url('issues') ?>">Issues</a>
        <?= icon('chevron-right', 12, 'muted') ?>
        <span class="breadcrumb-current">New issue</span>
    </nav>
</header>

<div class="page-narrow">
    <form class="form-card" method="post" action="<?= url('issues') ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="title">Title</label>
            <input id="title" name="title" type="text" maxlength="200" required value="<?= e(old('title')) ?>" placeholder="What needs to be done?" autofocus>
        </div>
        <div class="field">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="5" maxlength="10000" placeholder="Add details, links or acceptance criteria"><?= e(old('description')) ?></textarea>
        </div>
        <div class="field-grid">
            <div class="field">
                <label for="project_id">Project</label>
                <select id="project_id" name="project_id" required>
<?php foreach ($workspaceProjects as $option): ?>
                    <option value="<?= $option->id ?>"<?= option_html(project_html($option)) ?><?= (int) old('project_id', (string) $selectedProjectId) === $option->id ? ' selected' : '' ?>><?= e($option->name) ?> (<?= e($option->identifier) ?>)</option>
<?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="status_id">Status</label>
                <select id="status_id" name="status_id">
<?php foreach ($statuses as $status): ?>
                    <option value="<?= $status->id ?>"<?= option_html(status_html($status)) ?><?= (int) old('status_id', '2') === $status->id ? ' selected' : '' ?>><?= e($status->name) ?></option>
<?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="priority_id">Priority</label>
                <select id="priority_id" name="priority_id">
<?php foreach ($priorities as $priority): ?>
                    <option value="<?= $priority->id ?>"<?= option_html(priority_html($priority)) ?><?= (int) old('priority_id', '0') === $priority->id ? ' selected' : '' ?>><?= e($priority->name) ?></option>
<?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="assignee_id">Assignee</label>
                <select id="assignee_id" name="assignee_id">
                    <option value="0">No assignee</option>
<?php foreach ($workspaceMembers as $member): ?>
                    <option value="<?= $member->user->id ?>"<?= option_html($member->user->avatar(16)) ?><?= (int) old('assignee_id', '0') === $member->user->id ? ' selected' : '' ?>><?= e($member->user->name) ?></option>
<?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="due_date">Due date</label>
                <input id="due_date" name="due_date" type="date" value="<?= e(old('due_date')) ?>" data-placeholder="No due date">
            </div>
        </div>
        <div class="field">
            <label for="parent_id">Parent issue</label>
            <select id="parent_id" name="parent_id">
                <option value="0">No parent</option>
<?php foreach ($parentCandidates as $candidate): ?>
                <option value="<?= (int) $candidate['id'] ?>"<?= (int) $candidate['id'] === $parentId ? ' selected' : '' ?>><?= e($candidate['identifier']) ?> · <?= e(mb_strimwidth($candidate['title'], 0, 60, '…')) ?></option>
<?php endforeach; ?>
            </select>
        </div>
<?php if ($workspaceLabels !== []): ?>
        <fieldset class="field">
            <legend>Labels</legend>
            <div class="check-grid">
<?php foreach ($workspaceLabels as $label): ?>
                <label class="check-pill">
                    <input type="checkbox" name="label_ids[]" value="<?= $label->id ?>">
                    <span class="dot" style="--dot: <?= e($label->color) ?>"></span><?= e($label->name) ?>
                </label>
<?php endforeach; ?>
            </div>
        </fieldset>
<?php endif; ?>
        <div class="form-actions">
            <label class="switch">
                <input type="checkbox" name="create_more" value="1">
                <span class="switch-track" aria-hidden="true"></span>
                Create more
            </label>
            <a class="button button-ghost" href="<?= url('issues') ?>">Cancel</a>
            <button class="button button-primary" type="submit">Create issue</button>
        </div>
    </form>
</div>
