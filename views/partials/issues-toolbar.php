<?php

use Kanso\Support\IssueFilter;

$hidden = static function (array $query, array $except = []): string {
    $html = '';

    foreach ($query as $key => $value) {
        if (!in_array($key, $except, true)) {
            $html .= '<input type="hidden" name="' . e($key) . '" value="' . e($value) . '">';
        }
    }

    return $html;
};
$current = $filter->toQuery();
$exportQuery = $filter->toQuery(['project' => $project?->identifier, 'view' => null, 'group' => null]);
?>
<div class="toolbar">
    <nav class="tabs" aria-label="Issue scope">
<?php foreach (IssueFilter::SCOPES as $scopeKey => $scopeLabel): ?>
        <a class="tab<?= $filter->scope === $scopeKey ? ' is-active' : '' ?>" href="<?= url($route, $filter->toQuery(['scope' => $scopeKey === 'all' ? null : $scopeKey])) ?>"<?= $filter->scope === $scopeKey ? ' aria-current="page"' : '' ?>><?= e($scopeLabel) ?></a>
<?php endforeach; ?>
    </nav>

    <div class="toolbar-actions">
        <form class="search-field" method="get" action="/" role="search">
            <input type="hidden" name="r" value="<?= e($route) ?>">
            <?= $hidden($current, ['q']) ?>
            <?= icon('search', 14, 'muted') ?>
            <label class="visually-hidden" for="issue-search">Search issues</label>
            <input id="issue-search" type="search" name="q" value="<?= e($filter->search) ?>" placeholder="Search or KAN-12" data-shortcut-search>
        </form>

        <details class="menu filter-menu">
            <summary class="icon-button<?= $filter->activeFilterCount() > 0 ? ' has-indicator' : '' ?>" aria-label="Filter issues" data-tooltip="Filter" data-keys="F"><?= icon('filter', 15) ?></summary>
            <div class="menu-panel filter-panel" role="menu">
                <div class="menu-search">
                    <input type="text" placeholder="Add filter..." aria-label="Filter properties" data-menu-filter autocomplete="off">
                    <kbd>F</kbd>
                </div>
                <details class="submenu">
                    <summary class="menu-item"><?= icon('status-progress', 14) ?><span class="menu-item-label">Status</span><?= $filter->statusIds ? '<span class="menu-count">' . count($filter->statusIds) . '</span>' : '' ?><?= icon('chevron-right', 12, 'menu-arrow') ?></summary>
                    <div class="menu-panel submenu-panel" role="menu">
<?php foreach ($statuses as $status): ?>
<?php $checked = in_array($status->id, $filter->statusIds, true); ?>
                        <a class="menu-item" role="menuitemcheckbox" aria-checked="<?= $checked ? 'true' : 'false' ?>" href="<?= url($route, $filter->toggled('status', $status->id)) ?>">
                            <span class="menu-checkbox<?= $checked ? ' is-checked' : '' ?>"><?= icon('check', 10) ?></span>
                            <span class="status-icon" style="--status-color: <?= e($status->color) ?>"><?= icon($status->icon(), 14) ?></span>
                            <span class="menu-item-label"><?= e($status->name) ?></span>
                        </a>
<?php endforeach; ?>
                    </div>
                </details>
                <details class="submenu">
                    <summary class="menu-item"><?= icon('priority-high', 14) ?><span class="menu-item-label">Priority</span><?= $filter->priorityIds ? '<span class="menu-count">' . count($filter->priorityIds) . '</span>' : '' ?><?= icon('chevron-right', 12, 'menu-arrow') ?></summary>
                    <div class="menu-panel submenu-panel" role="menu">
<?php foreach ($priorities as $priority): ?>
<?php $checked = in_array($priority->id, $filter->priorityIds, true); ?>
                        <a class="menu-item" role="menuitemcheckbox" aria-checked="<?= $checked ? 'true' : 'false' ?>" href="<?= url($route, $filter->toggled('priority', $priority->id)) ?>">
                            <span class="menu-checkbox<?= $checked ? ' is-checked' : '' ?>"><?= icon('check', 10) ?></span>
                            <span class="priority-icon priority-<?= $priority->id ?>"><?= icon($priority->icon(), 14) ?></span>
                            <span class="menu-item-label"><?= e($priority->name) ?></span>
                        </a>
<?php endforeach; ?>
                    </div>
                </details>
                <details class="submenu">
                    <summary class="menu-item"><?= icon('user', 14) ?><span class="menu-item-label">Assignee</span><?= $filter->assignee !== null ? '<span class="menu-count">1</span>' : '' ?><?= icon('chevron-right', 12, 'menu-arrow') ?></summary>
                    <div class="menu-panel submenu-panel" role="menu">
<?php $assigneeOptions = array_merge([['none', 'No assignee', null]], array_map(static fn ($member) => [(string) $member->user->id, $member->user->name, $member->user], $workspaceMembers)); ?>
<?php foreach ($assigneeOptions as [$assigneeValue, $assigneeName, $assigneeUser]): ?>
<?php $checked = $filter->assignee === $assigneeValue; ?>
                        <a class="menu-item" role="menuitemradio" aria-checked="<?= $checked ? 'true' : 'false' ?>" href="<?= url($route, $filter->toQuery(['assignee' => $checked ? null : $assigneeValue])) ?>">
                            <span class="menu-checkbox is-round<?= $checked ? ' is-checked' : '' ?>"><?= icon('check', 10) ?></span>
                            <?= $assigneeUser !== null ? $assigneeUser->avatar(18) : '<span class="assignee-empty" style="--avatar-size: 18px">' . icon('user', 12) . '</span>' ?>
                            <span class="menu-item-label"><?= e($assigneeName) ?></span>
                        </a>
<?php endforeach; ?>
                    </div>
                </details>
<?php if ($workspaceLabels !== []): ?>
                <details class="submenu">
                    <summary class="menu-item"><?= icon('tag', 14) ?><span class="menu-item-label">Labels</span><?= $filter->labelIds ? '<span class="menu-count">' . count($filter->labelIds) . '</span>' : '' ?><?= icon('chevron-right', 12, 'menu-arrow') ?></summary>
                    <div class="menu-panel submenu-panel" role="menu">
<?php foreach ($workspaceLabels as $label): ?>
<?php $checked = in_array($label->id, $filter->labelIds, true); ?>
                        <a class="menu-item" role="menuitemcheckbox" aria-checked="<?= $checked ? 'true' : 'false' ?>" href="<?= url($route, $filter->toggled('label', $label->id)) ?>">
                            <span class="menu-checkbox<?= $checked ? ' is-checked' : '' ?>"><?= icon('check', 10) ?></span>
                            <span class="dot" style="--dot: <?= e($label->color) ?>"></span>
                            <span class="menu-item-label"><?= e($label->name) ?></span>
                        </a>
<?php endforeach; ?>
                    </div>
                </details>
<?php endif; ?>
                <div class="menu-separator"></div>
                <details class="submenu">
                    <summary class="menu-item"><?= icon('calendar', 14) ?><span class="menu-item-label">Due date</span><?= $filter->due !== '' ? '<span class="menu-count">1</span>' : '' ?><?= icon('chevron-right', 12, 'menu-arrow') ?></summary>
                    <div class="menu-panel submenu-panel" role="menu">
<?php foreach (IssueFilter::DUE_OPTIONS as $dueKey => $dueLabel): ?>
<?php $checked = $filter->due === $dueKey; ?>
                        <a class="menu-item" role="menuitemradio" aria-checked="<?= $checked ? 'true' : 'false' ?>" href="<?= url($route, $filter->toQuery(['due' => $checked ? null : $dueKey])) ?>">
                            <span class="menu-checkbox is-round<?= $checked ? ' is-checked' : '' ?>"><?= icon('check', 10) ?></span>
                            <span class="menu-item-label"><?= e($dueLabel) ?></span>
                        </a>
<?php endforeach; ?>
                    </div>
                </details>
                <details class="submenu">
                    <summary class="menu-item"><?= icon('clock', 14) ?><span class="menu-item-label">Created date</span><?= ($filter->createdFrom || $filter->createdTo) ? '<span class="menu-count">1</span>' : '' ?><?= icon('chevron-right', 12, 'menu-arrow') ?></summary>
                    <form class="menu-panel submenu-panel date-range" method="get" action="/">
                        <input type="hidden" name="r" value="<?= e($route) ?>">
                        <?= $hidden($current, ['from', 'to']) ?>
                        <div class="menu-heading">Created between</div>
                        <label class="date-range-field"><span>From</span><input type="date" name="from" value="<?= e($filter->createdFrom) ?>" aria-label="Created from" data-placeholder="Any date"></label>
                        <label class="date-range-field"><span>To</span><input type="date" name="to" value="<?= e($filter->createdTo) ?>" aria-label="Created to" data-placeholder="Any date"></label>
                        <div class="menu-footer"><button class="button button-primary button-sm" type="submit">Apply</button></div>
                    </form>
                </details>
<?php if ($filter->activeFilterCount() > 0): ?>
                <div class="menu-separator"></div>
                <a class="menu-item" href="<?= url($route, $filter->withoutFilters()) ?>"><?= icon('x', 14) ?><span class="menu-item-label">Clear all filters</span></a>
<?php endif; ?>
            </div>
        </details>

        <details class="menu display-menu">
            <summary class="icon-button" aria-label="Display options" data-tooltip="Display options"><?= icon('sliders', 15) ?></summary>
            <form class="menu-panel display-panel" method="get" action="/" data-auto-submit>
                <input type="hidden" name="r" value="<?= e($route) ?>">
                <?= $hidden($current, ['view', 'group', 'order']) ?>
                <div class="segmented" role="radiogroup" aria-label="Layout">
                    <label class="segment<?= $filter->view === 'list' ? ' is-active' : '' ?>">
                        <input type="radio" name="view" value="list"<?= $filter->view === 'list' ? ' checked' : '' ?>><?= icon('list', 14) ?>List
                    </label>
                    <label class="segment<?= $filter->view === 'board' ? ' is-active' : '' ?>">
                        <input type="radio" name="view" value="board"<?= $filter->view === 'board' ? ' checked' : '' ?>><?= icon('columns', 14) ?>Board
                    </label>
                </div>
                <label class="display-row">
                    <span>Grouping</span>
                    <select name="group" aria-label="Grouping" data-trigger="chip-button"<?= $filter->view === 'board' ? ' disabled' : '' ?>>
<?php foreach (IssueFilter::GROUPS as $groupKey => $groupLabel): ?>
                        <option value="<?= e($groupKey) ?>"<?= $filter->group === $groupKey ? ' selected' : '' ?>><?= e($groupLabel) ?></option>
<?php endforeach; ?>
                    </select>
                </label>
                <label class="display-row">
                    <span>Ordering</span>
                    <select name="order" aria-label="Ordering" data-trigger="chip-button">
<?php foreach (IssueFilter::ORDERS as $orderKey => $orderLabel): ?>
                        <option value="<?= e($orderKey) ?>"<?= $filter->order === $orderKey ? ' selected' : '' ?>><?= e($orderLabel) ?></option>
<?php endforeach; ?>
                    </select>
                </label>
                <noscript><button class="button button-primary" type="submit">Apply</button></noscript>
            </form>
        </details>

<?php if (can('export.data')): ?>
        <details class="menu export-menu">
            <summary class="icon-button" aria-label="Export" data-tooltip="Export"><?= icon('download', 15) ?></summary>
            <div class="menu-panel menu-panel-right">
                <div class="menu-heading">Export current view</div>
                <a class="menu-item" href="<?= url('issues/export', $exportQuery) ?>"><?= icon('download', 14) ?>Download CSV</a>
                <a class="menu-item" href="<?= url('issues/print', $exportQuery) ?>" target="_blank" rel="noopener"><?= icon('printer', 14) ?>Printable summary</a>
            </div>
        </details>
<?php endif; ?>
    </div>
</div>
<?php if ($filter->activeFilterCount() > 0): ?>
<div class="active-filters" aria-label="Active filters">
<?php foreach ($filter->statusIds as $statusId): ?>
<?php if (isset($statuses[$statusId])): ?>
    <a class="filter-chip" href="<?= url($route, $filter->toggled('status', $statusId)) ?>">Status is <?= e($statuses[$statusId]->name) ?><?= icon('x', 12) ?></a>
<?php endif; ?>
<?php endforeach; ?>
<?php foreach ($filter->priorityIds as $priorityId): ?>
<?php if (isset($priorities[$priorityId])): ?>
    <a class="filter-chip" href="<?= url($route, $filter->toggled('priority', $priorityId)) ?>">Priority is <?= e($priorities[$priorityId]->name) ?><?= icon('x', 12) ?></a>
<?php endif; ?>
<?php endforeach; ?>
<?php foreach ($workspaceLabels as $label): ?>
<?php if (in_array($label->id, $filter->labelIds, true)): ?>
    <a class="filter-chip" href="<?= url($route, $filter->toggled('label', $label->id)) ?>">Label is <?= e($label->name) ?><?= icon('x', 12) ?></a>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($filter->assignee !== null && empty($mine)): ?>
<?php $assigneeChipName = $filter->assignee === 'none' ? 'nobody' : (array_values(array_filter($workspaceMembers, static fn ($member) => (string) $member->user->id === $filter->assignee))[0]->user->name ?? 'unknown'); ?>
    <a class="filter-chip" href="<?= url($route, $filter->toQuery(['assignee' => null])) ?>">Assigned to <?= e($assigneeChipName) ?><?= icon('x', 12) ?></a>
<?php endif; ?>
<?php if ($filter->due !== ''): ?>
    <a class="filter-chip" href="<?= url($route, $filter->toQuery(['due' => null])) ?>"><?= e(IssueFilter::DUE_OPTIONS[$filter->due]) ?><?= icon('x', 12) ?></a>
<?php endif; ?>
<?php if ($filter->createdFrom !== null): ?>
    <a class="filter-chip" href="<?= url($route, $filter->toQuery(['from' => null])) ?>">Created after <?= e($filter->createdFrom) ?><?= icon('x', 12) ?></a>
<?php endif; ?>
<?php if ($filter->createdTo !== null): ?>
    <a class="filter-chip" href="<?= url($route, $filter->toQuery(['to' => null])) ?>">Created before <?= e($filter->createdTo) ?><?= icon('x', 12) ?></a>
<?php endif; ?>
<?php if ($filter->search !== ''): ?>
    <a class="filter-chip" href="<?= url($route, $filter->toQuery(['q' => null])) ?>">Matches “<?= e($filter->search) ?>”<?= icon('x', 12) ?></a>
<?php endif; ?>
    <a class="filter-clear" href="<?= url($route, $filter->withoutFilters()) ?>">Clear</a>
</div>
<?php endif; ?>
