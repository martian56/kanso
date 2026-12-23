<form class="menu-panel" method="post" action="<?= e($action) ?>" data-remote role="menu">
    <?= csrf_field() ?>
    <div class="menu-search">
        <input type="text" placeholder="Assign to..." aria-label="Filter members" data-menu-filter autocomplete="off">
        <kbd>A</kbd>
    </div>
    <button class="menu-item<?= $current === 0 ? ' is-selected' : '' ?>" type="submit" name="assignee_id" value="0" role="menuitemradio" aria-checked="<?= $current === 0 ? 'true' : 'false' ?>">
        <span class="assignee-empty" style="--avatar-size: 18px"><?= icon('user', 12) ?></span>
        <span class="menu-item-label">No assignee</span>
        <?= icon('check', 14, 'menu-check') ?>
    </button>
<?php foreach ($members as $member): ?>
    <button class="menu-item<?= $current === $member->user->id ? ' is-selected' : '' ?>" type="submit" name="assignee_id" value="<?= $member->user->id ?>" role="menuitemradio" aria-checked="<?= $current === $member->user->id ? 'true' : 'false' ?>">
        <?= $member->user->avatar(18) ?>
        <span class="menu-item-label"><?= e($member->user->name) ?></span>
        <?= icon('check', 14, 'menu-check') ?>
    </button>
<?php endforeach; ?>
</form>
