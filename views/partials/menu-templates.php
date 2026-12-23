<template id="menu-template-status">
    <form class="menu-panel" method="post" action="" data-remote role="menu">
        <?= csrf_field() ?>
        <div class="menu-search">
            <input type="text" placeholder="Change status..." aria-label="Filter statuses" data-menu-filter autocomplete="off">
            <kbd>S</kbd>
        </div>
<?php foreach (array_values($statuses) as $index => $status): ?>
        <button class="menu-item" type="submit" name="status_id" value="<?= $status->id ?>" role="menuitemradio" aria-checked="false">
            <span class="status-icon" style="--status-color: <?= e($status->color) ?>"><?= icon($status->icon(), 14) ?></span>
            <span class="menu-item-label"><?= e($status->name) ?></span>
            <?= icon('check', 14, 'menu-check') ?>
            <kbd><?= $index + 1 ?></kbd>
        </button>
<?php endforeach; ?>
    </form>
</template>
<template id="menu-template-assignee">
<?= $this->partial('assignee-options', ['action' => '', 'current' => -1, 'members' => $members]) ?>
</template>
<template id="menu-template-priority">
    <form class="menu-panel" method="post" action="" data-remote role="menu">
        <?= csrf_field() ?>
        <div class="menu-search">
            <input type="text" placeholder="Set priority to..." aria-label="Filter priorities" data-menu-filter autocomplete="off">
            <kbd>P</kbd>
        </div>
<?php foreach (array_values($priorities) as $priority): ?>
        <button class="menu-item" type="submit" name="priority_id" value="<?= $priority->id ?>" role="menuitemradio" aria-checked="false">
            <span class="priority-icon priority-<?= $priority->id ?>"><?= icon($priority->icon(), 14) ?></span>
            <span class="menu-item-label"><?= e($priority->name) ?></span>
            <?= icon('check', 14, 'menu-check') ?>
            <kbd><?= $priority->id ?></kbd>
        </button>
<?php endforeach; ?>
    </form>
</template>
