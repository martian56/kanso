<?php
$showLabel = $showLabel ?? false;
$lazy = $lazy ?? false;
$priorityTrigger = '<span class="priority-icon priority-' . $issue->priority->id . '">' . icon($issue->priority->icon(), 14) . '</span>'
    . ($showLabel ? '<span>' . e($issue->priority->name) . '</span>' : '');
?>
<?php if (can('issues.update')): ?>
<details class="menu priority-menu"<?= $lazy ? ' data-lazy-menu="priority" data-action="' . url('issue/' . $issue->identifier()) . '" data-current="' . $issue->priority->id . '"' : '' ?>>
    <summary class="<?= $showLabel ? 'property-button' : 'icon-trigger' ?>" aria-label="Change priority, currently <?= e($issue->priority->name) ?>" data-tooltip="Change priority" data-keys="P"><?= $priorityTrigger ?></summary>
<?php if (!$lazy): ?>
    <form class="menu-panel" method="post" action="<?= url('issue/' . $issue->identifier()) ?>" data-remote role="menu">
        <?= csrf_field() ?>
        <div class="menu-search">
            <input type="text" placeholder="Set priority to..." aria-label="Filter priorities" data-menu-filter autocomplete="off">
            <kbd>P</kbd>
        </div>
<?php foreach (array_values($priorities) as $priority): ?>
        <button class="menu-item<?= $priority->id === $issue->priority->id ? ' is-selected' : '' ?>" type="submit" name="priority_id" value="<?= $priority->id ?>" role="menuitemradio" aria-checked="<?= $priority->id === $issue->priority->id ? 'true' : 'false' ?>">
            <span class="priority-icon priority-<?= $priority->id ?>"><?= icon($priority->icon(), 14) ?></span>
            <span class="menu-item-label"><?= e($priority->name) ?></span>
            <?= icon('check', 14, 'menu-check') ?>
            <kbd><?= $priority->id ?></kbd>
        </button>
<?php endforeach; ?>
    </form>
<?php endif; ?>
</details>
<?php else: ?>
<span class="<?= $showLabel ? 'property-button is-static' : 'icon-trigger is-static' ?>" title="<?= e($issue->priority->name) ?>"><?= $priorityTrigger ?></span>
<?php endif; ?>
