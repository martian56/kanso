<?php
$showLabel = $showLabel ?? false;
$lazy = $lazy ?? false;
$size = $showLabel ? 18 : 20;
$assigneeTrigger = ($issue->assigneeId !== null
        ? $issue->assigneeAvatar($size)
        : '<span class="assignee-empty" style="--avatar-size: ' . $size . 'px">' . icon('user', $size - 6) . '</span>')
    . ($showLabel ? '<span>' . e($issue->assigneeName ?? 'Assign') . '</span>' : '');
$assigneeLabel = $issue->assigneeName !== null ? 'Assigned to ' . $issue->assigneeName : 'Unassigned';
?>
<?php if (can('issues.update')): ?>
<details class="menu assignee-menu"<?= $lazy ? ' data-lazy-menu="assignee" data-action="' . url('issue/' . $issue->identifier()) . '" data-current="' . (int) $issue->assigneeId . '"' : '' ?>>
    <summary class="<?= $showLabel ? 'property-button' : 'icon-trigger assignee-trigger' ?>" aria-label="Change assignee. <?= e($assigneeLabel) ?>" data-tooltip="<?= e($assigneeLabel) ?>" data-keys="A"><?= $assigneeTrigger ?></summary>
<?php if (!$lazy): ?>
    <?= $this->partial('assignee-options', ['action' => url('issue/' . $issue->identifier()), 'current' => (int) $issue->assigneeId, 'members' => $members]) ?>
<?php endif; ?>
</details>
<?php else: ?>
<span class="<?= $showLabel ? 'property-button is-static' : 'icon-trigger assignee-trigger is-static' ?>" title="<?= e($assigneeLabel) ?>"><?= $assigneeTrigger ?></span>
<?php endif; ?>
