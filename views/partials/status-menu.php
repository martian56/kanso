<?php
$iconSize = $iconSize ?? 14;
$showLabel = $showLabel ?? false;
$lazy = $lazy ?? false;
$statusTrigger = '<span class="status-icon" style="--status-color: ' . e($issue->status->color) . '">' . icon($issue->status->icon(), $iconSize) . '</span>'
    . ($showLabel ? '<span>' . e($issue->status->name) . '</span>' : '');
?>
<?php if (can('issues.update')): ?>
<details class="menu status-menu"<?= $lazy ? ' data-lazy-menu="status" data-action="' . url('issue/' . $issue->identifier()) . '" data-current="' . $issue->status->id . '"' : '' ?>>
    <summary class="<?= $showLabel ? 'property-button' : 'icon-trigger' ?>" aria-label="Change status, currently <?= e($issue->status->name) ?>" data-tooltip="Change status" data-keys="S"><?= $statusTrigger ?></summary>
<?php if (!$lazy): ?>
    <form class="menu-panel" method="post" action="<?= url('issue/' . $issue->identifier()) ?>" data-remote role="menu">
        <?= csrf_field() ?>
        <div class="menu-search">
            <input type="text" placeholder="Change status..." aria-label="Filter statuses" data-menu-filter autocomplete="off">
            <kbd>S</kbd>
        </div>
<?php foreach (array_values($statuses) as $index => $status): ?>
        <button class="menu-item<?= $status->id === $issue->status->id ? ' is-selected' : '' ?>" type="submit" name="status_id" value="<?= $status->id ?>" role="menuitemradio" aria-checked="<?= $status->id === $issue->status->id ? 'true' : 'false' ?>">
            <span class="status-icon" style="--status-color: <?= e($status->color) ?>"><?= icon($status->icon(), 14) ?></span>
            <span class="menu-item-label"><?= e($status->name) ?></span>
            <?= icon('check', 14, 'menu-check') ?>
            <kbd><?= $index + 1 ?></kbd>
        </button>
<?php endforeach; ?>
    </form>
<?php endif; ?>
</details>
<?php else: ?>
<span class="<?= $showLabel ? 'property-button is-static' : 'icon-trigger is-static' ?>" title="<?= e($issue->status->name) ?>"><?= $statusTrigger ?></span>
<?php endif; ?>
