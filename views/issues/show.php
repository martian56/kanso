<?php

use Kanso\Support\Format;

$canEdit = can('issues.update');
$issueUrl = url('issue/' . $issue->identifier());
?>
<header class="page-header">
    <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <span class="project-icon" style="--project-color: <?= e($issue->projectColor) ?>"><?= icon('box', 14) ?></span>
        <a href="<?= url('project/' . $issue->projectIdentifier) ?>"><?= e($issue->projectName) ?></a>
        <?= icon('chevron-right', 12, 'muted') ?>
<?php if ($issue->parentIdentifier !== null): ?>
        <a href="<?= url('issue/' . $issue->parentIdentifier) ?>"><?= e($issue->parentIdentifier) ?></a>
        <?= icon('chevron-right', 12, 'muted') ?>
<?php endif; ?>
        <span class="breadcrumb-current"><?= e($issue->identifier()) ?></span>
        <span class="breadcrumb-title hide-sm"><?= e($issue->title) ?></span>
    </nav>
    <div class="page-header-actions">
        <button class="icon-button" type="button" data-copy="<?= e($issue->identifier()) ?>" aria-label="Copy issue ID" data-tooltip="Copy issue ID"><?= icon('link', 15) ?></button>
<?php if (can('issues.delete')): ?>
        <details class="menu">
            <summary class="icon-button" aria-label="More actions"><?= icon('more', 15) ?></summary>
            <div class="menu-panel menu-panel-right">
<?php if ($issue->isArchived()): ?>
                <form method="post" action="<?= url('issue/' . $issue->identifier() . '/restore') ?>">
                    <?= csrf_field() ?>
                    <button class="menu-item" type="submit"><?= icon('restore', 14) ?>Restore issue</button>
                </form>
<?php else: ?>
                <form method="post" action="<?= url('issue/' . $issue->identifier() . '/archive') ?>">
                    <?= csrf_field() ?>
                    <button class="menu-item" type="submit"><?= icon('archive', 14) ?>Archive issue</button>
                </form>
<?php endif; ?>
                <div class="menu-separator"></div>
                <form method="post" action="<?= url('issue/' . $issue->identifier() . '/delete') ?>" class="confirm-form">
                    <?= csrf_field() ?>
                    <details class="confirm">
                        <summary class="menu-item is-danger"><?= icon('trash', 14) ?>Delete issue…</summary>
                        <div class="confirm-body">
                            <p>This permanently deletes <?= e($issue->identifier()) ?>, its comments and history.</p>
                            <button class="button button-danger" type="submit">Delete permanently</button>
                        </div>
                    </details>
                </form>
            </div>
        </details>
<?php endif; ?>
    </div>
</header>

<div class="issue-page">
    <article class="issue-main">
<?php if ($issue->isArchived()): ?>
        <div class="banner"><?= icon('archive', 15) ?>This issue was archived <?= e(relative_time($issue->archivedAt)) ?>. It is hidden from lists and charts.</div>
<?php endif; ?>

<?php if ($canEdit): ?>
        <form class="issue-edit" method="post" action="<?= $issueUrl ?>" data-remote data-autosave>
            <?= csrf_field() ?>
            <label class="visually-hidden" for="issue-title">Title</label>
            <textarea class="issue-title-input" id="issue-title" name="title" rows="1" maxlength="200" required data-autogrow><?= e($issue->title) ?></textarea>
            <label class="visually-hidden" for="issue-description">Description</label>
            <textarea class="issue-description-input" id="issue-description" name="description" rows="3" placeholder="Add description..." maxlength="10000" data-autogrow><?= e($issue->description ?? '') ?></textarea>
            <noscript><button class="button" type="submit">Save changes</button></noscript>
        </form>
<?php $descriptionLinks = links_in($issue->description); ?>
<?php if ($descriptionLinks !== []): ?>
        <div class="issue-links" aria-label="Links in the description">
<?php foreach ($descriptionLinks as $link): ?>
            <a href="<?= e($link) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= icon('link', 13) ?><span><?= e(preg_replace('~^https?://(www\.)?~i', '', $link)) ?></span></a>
<?php endforeach; ?>
        </div>
<?php endif; ?>
<?php else: ?>
        <h1 class="issue-title-static"><?= e($issue->title) ?></h1>
        <div class="issue-description-static"><?= $issue->description !== null ? rich_text($issue->description) : '<span class="muted">No description.</span>' ?></div>
<?php endif; ?>

        <section class="sub-issues" aria-labelledby="sub-issues-heading">
            <header class="section-header">
                <h2 id="sub-issues-heading">Sub-issues</h2>
<?php if ($children !== []): ?>
                <span class="sub-progress">
                    <span class="progress-ring" style="--progress: <?= (int) $issue->progress() ?>"></span>
                    <?= $issue->childDoneCount ?>/<?= $issue->childCount ?> done · <?= (int) $issue->progress() ?>%
                </span>
<?php endif; ?>
            </header>
<?php if ($children !== []): ?>
            <div class="sub-issue-list">
<?php foreach ($children as $child): ?>
                <?= $this->partial('issue-row', ['issue' => $child, 'statuses' => $statuses, 'priorities' => $priorities, 'showProject' => $child->projectId !== $issue->projectId]) ?>
<?php endforeach; ?>
            </div>
<?php endif; ?>
<?php if (can('issues.create') && $issue->parentId === null && !$issue->isArchived()): ?>
            <form class="inline-create" method="post" action="<?= url('issues') ?>" data-remote>
                <?= csrf_field() ?>
                <input type="hidden" name="parent_id" value="<?= $issue->id ?>">
                <input type="hidden" name="project_id" value="<?= $issue->projectId ?>">
                <input type="hidden" name="priority_id" value="0">
                <?= icon('plus', 14, 'muted') ?>
                <label class="visually-hidden" for="sub-issue-title">Sub-issue title</label>
                <input id="sub-issue-title" type="text" name="title" placeholder="Add sub-issue" maxlength="200" required autocomplete="off">
                <button class="button button-ghost button-sm" type="submit">Add</button>
            </form>
<?php endif; ?>
        </section>

        <section class="activity" id="activity" aria-labelledby="activity-heading">
            <header class="section-header">
                <h2 id="activity-heading">Activity</h2>
            </header>
            <ol class="timeline">
<?php foreach ($timeline as $entry): ?>
<?php if ($entry['type'] === 'comment'): ?>
<?php $comment = $entry['item']; ?>
<?php $isAuthor = $comment->userId === $currentUserId; ?>
<?php $canEditComment = $isAuthor && can('comments.create'); ?>
<?php $canDeleteComment = $isAuthor || can('members.manage'); ?>
<?php $commentUrl = url('issue/' . $issue->identifier() . '/comment/' . $comment->id); ?>
                <li class="timeline-comment" id="comment-<?= $comment->id ?>">
                    <div class="comment-header">
                        <?= $comment->authorAvatar(20) ?>
                        <strong><?= e($comment->authorName) ?></strong>
                        <time datetime="<?= e($comment->createdAt->format('c')) ?>" title="<?= e($comment->createdAt->format('M j, Y H:i')) ?>"><?= e(relative_time($comment->createdAt)) ?></time>
<?php if ($comment->editedAt !== null): ?>
                        <span class="comment-edited" title="Edited <?= e($comment->editedAt->format('M j, Y H:i')) ?>">edited</span>
<?php endif; ?>
<?php if ($canEditComment || $canDeleteComment): ?>
                        <div class="comment-actions">
<?php if ($canEditComment): ?>
                            <a class="icon-button icon-button-sm" href="<?= url('issue/' . $issue->identifier(), ['edit_comment' => (string) $comment->id]) ?>#comment-<?= $comment->id ?>" aria-label="Edit comment"><?= icon('pencil', 13) ?></a>
<?php endif; ?>
<?php if ($canDeleteComment): ?>
                            <form method="post" action="<?= $commentUrl ?>/delete">
                                <?= csrf_field() ?>
                                <button class="icon-button icon-button-sm is-danger" type="submit" aria-label="Delete comment" data-confirm="Delete this comment? This cannot be undone."><?= icon('trash', 13) ?></button>
                            </form>
<?php endif; ?>
                        </div>
<?php endif; ?>
                    </div>
<?php if ($canEditComment && $editingCommentId === $comment->id): ?>
                    <form class="comment-edit-form" method="post" action="<?= $commentUrl ?>">
                        <?= csrf_field() ?>
                        <label class="visually-hidden" for="comment-edit-<?= $comment->id ?>">Edit comment</label>
                        <textarea id="comment-edit-<?= $comment->id ?>" name="body" rows="3" maxlength="5000" required data-autogrow autofocus><?= e($comment->body) ?></textarea>
                        <div class="comment-edit-actions">
                            <a class="button button-ghost button-sm" href="<?= url('issue/' . $issue->identifier()) ?>#comment-<?= $comment->id ?>">Cancel</a>
                            <button class="button button-primary button-sm" type="submit">Save</button>
                        </div>
                    </form>
<?php else: ?>
                    <div class="comment-body"><?= rich_text($comment->body) ?></div>
<?php endif; ?>
                </li>
<?php else: ?>
<?php $activity = $entry['item']; ?>
                <li class="timeline-event">
                    <span class="timeline-icon"><?= icon($activity->icon(), 12) ?></span>
                    <span><strong><?= e($activity->actorName) ?></strong> <?= e($activity->summary()) ?></span>
                    <span class="timeline-dot">·</span>
                    <time datetime="<?= e($activity->createdAt->format('c')) ?>" title="<?= e($activity->createdAt->format('M j, Y H:i')) ?>"><?= e(relative_time($activity->createdAt)) ?></time>
                </li>
<?php endif; ?>
<?php endforeach; ?>
            </ol>
<?php if (can('comments.create')): ?>
            <form class="comment-form" method="post" action="<?= url('issue/' . $issue->identifier() . '/comments') ?>" data-remote>
                <?= csrf_field() ?>
                <label class="visually-hidden" for="comment-body">Leave a comment</label>
                <textarea id="comment-body" name="body" rows="2" placeholder="Leave a comment..." maxlength="5000" required data-autogrow data-submit-on-enter></textarea>
                <div class="comment-actions">
                    <span class="hint"><kbd>Ctrl</kbd><kbd>Enter</kbd> to send</span>
                    <button class="icon-button is-raised" type="submit" aria-label="Send comment"><?= icon('arrow-up', 14) ?></button>
                </div>
            </form>
<?php endif; ?>
        </section>
    </article>

    <aside class="issue-sidebar" aria-label="Issue properties">
        <div class="property-group">
            <h2 class="property-heading">Properties</h2>
            <div class="property">
                <?= $this->partial('status-menu', ['issue' => $issue, 'statuses' => $statuses, 'showLabel' => true]) ?>
            </div>
            <div class="property">
                <?= $this->partial('priority-menu', ['issue' => $issue, 'priorities' => $priorities, 'showLabel' => true]) ?>
            </div>
            <div class="property">
                <?= $this->partial('assignee-menu', ['issue' => $issue, 'members' => $workspaceMembers, 'showLabel' => true]) ?>
            </div>
            <div class="property">
<?php if ($canEdit): ?>
                <form method="post" action="<?= $issueUrl ?>" data-remote data-auto-submit class="property-form">
                    <?= csrf_field() ?>
                    <div class="property-date<?= $issue->dueState() ? ' is-' . $issue->dueState() : '' ?>">
                        <input type="date" name="due_date" value="<?= e($issue->dueDate?->format('Y-m-d') ?? '') ?>" aria-label="Due date" data-trigger="property-button" data-placeholder="Set due date">
                    </div>
                    <noscript><button class="button button-sm" type="submit">Save</button></noscript>
                </form>
<?php else: ?>
                <span class="property-button is-static"><?= icon('calendar', 14) ?><?= $issue->dueDate ? e(Format::dueLabel($issue->dueDate)) : 'No due date' ?></span>
<?php endif; ?>
            </div>
        </div>

        <div class="property-group">
            <h2 class="property-heading">Labels</h2>
            <div class="label-list">
<?php foreach ($issue->labels() as $label): ?>
                <span class="chip"><span class="dot" style="--dot: <?= e($label->color) ?>"></span><?= e($label->name) ?></span>
<?php endforeach; ?>
<?php if ($canEdit && $workspaceLabels !== []): ?>
                <details class="menu label-picker">
                    <summary class="icon-button icon-button-sm" aria-label="Edit labels" data-tooltip="Edit labels" data-keys="L"><?= icon('plus', 14) ?></summary>
                    <form class="menu-panel" method="post" action="<?= $issueUrl ?>" data-remote>
                        <?= csrf_field() ?>
                        <input type="hidden" name="labels_submitted" value="1">
                        <div class="menu-search">
                            <input type="text" placeholder="Change labels..." aria-label="Filter labels" data-menu-filter autocomplete="off">
                            <kbd>L</kbd>
                        </div>
<?php foreach ($workspaceLabels as $label): ?>
                        <label class="menu-item menu-check-item">
                            <input type="checkbox" name="label_ids[]" value="<?= $label->id ?>"<?= in_array($label->id, $issue->labelIds(), true) ? ' checked' : '' ?>>
                            <span class="dot" style="--dot: <?= e($label->color) ?>"></span>
                            <span class="menu-item-label"><?= e($label->name) ?></span>
                        </label>
<?php endforeach; ?>
                        <div class="menu-footer"><button class="button button-primary button-sm" type="submit">Apply</button></div>
                    </form>
                </details>
<?php elseif ($issue->labels() === []): ?>
                <span class="muted">No labels</span>
<?php endif; ?>
            </div>
        </div>

        <div class="property-group">
            <h2 class="property-heading">Project</h2>
<?php if ($canEdit): ?>
            <form method="post" action="<?= $issueUrl ?>" data-remote data-auto-submit class="property-form">
                <?= csrf_field() ?>
                <select name="project_id" aria-label="Project" data-trigger="property-button" data-search="Move to project...">
<?php foreach ($workspaceProjects as $option): ?>
                    <option value="<?= $option->id ?>"<?= option_html(project_html($option)) ?><?= $option->id === $issue->projectId ? ' selected' : '' ?>><?= e($option->name) ?></option>
<?php endforeach; ?>
                </select>
                <noscript><button class="button button-sm" type="submit">Move</button></noscript>
            </form>
<?php else: ?>
            <span class="property-button is-static"><span class="project-icon" style="--project-color: <?= e($issue->projectColor) ?>"><?= icon('box', 14) ?></span><?= e($issue->projectName) ?></span>
<?php endif; ?>
        </div>

<?php if ($canEdit && ($issue->childCount === 0)): ?>
        <div class="property-group">
            <h2 class="property-heading">Parent issue</h2>
            <form method="post" action="<?= $issueUrl ?>" data-remote data-auto-submit class="property-form">
                <?= csrf_field() ?>
                <select name="parent_id" aria-label="Parent issue" data-trigger="property-button" data-search="Set parent issue...">
                    <option value="0"<?= option_html(icon('sub-issue', 14, 'muted')) ?>>No parent</option>
<?php foreach ($parentCandidates as $candidate): ?>
                    <option value="<?= (int) $candidate['id'] ?>"<?= option_html(icon('sub-issue', 14, 'muted')) ?> data-label="<?= e($candidate['identifier']) ?> <?= e(mb_strimwidth($candidate['title'], 0, 34, '…')) ?>"<?= (int) $candidate['id'] === $issue->parentId ? ' selected' : '' ?>><?= e($candidate['identifier']) ?> · <?= e($candidate['title']) ?></option>
<?php endforeach; ?>
                </select>
                <noscript><button class="button button-sm" type="submit">Save</button></noscript>
            </form>
        </div>
<?php endif; ?>

        <dl class="property-dates">
            <div><dt>Created</dt><dd><time datetime="<?= e($issue->createdAt->format('c')) ?>"><?= e($issue->createdAt->format('M j, Y · H:i')) ?></time></dd></div>
            <div><dt>Updated</dt><dd><time datetime="<?= e($issue->updatedAt->format('c')) ?>"><?= e(relative_time($issue->updatedAt)) ?></time></dd></div>
<?php if ($issue->completedAt !== null): ?>
            <div><dt>Completed</dt><dd><time datetime="<?= e($issue->completedAt->format('c')) ?>"><?= e($issue->completedAt->format('M j, Y')) ?></time></dd></div>
<?php endif; ?>
        </dl>
    </aside>
</div>
