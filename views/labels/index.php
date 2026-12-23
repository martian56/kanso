<?php

use Kanso\Domain\Label;

$canManage = can('labels.manage');
$swatches = static function (string $selected, string $prefix): string {
    $html = '<div class="swatches swatches-sm">';

    foreach (Label::COLORS as $color) {
        $html .= '<label class="swatch" style="--swatch: ' . e($color) . '"><input type="radio" name="color" value="' . e($color) . '"'
            . ($selected === $color ? ' checked' : '') . '><span class="visually-hidden">' . e($prefix . ' ' . $color) . '</span></label>';
    }

    return $html . '</div>';
};
?>
<header class="page-header">
    <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
    <nav class="breadcrumb" aria-label="Breadcrumb"><span class="breadcrumb-current">Labels</span></nav>
</header>

<div class="page-scroll">
    <div class="page-content page-content-md">
        <div class="settings-heading">
            <div>
                <h1 class="settings-title">Issue labels</h1>
                <p class="muted">Labels are shared by all your projects. An issue can have several labels, and a label can be on many issues.</p>
            </div>
        </div>

<?php if ($canManage): ?>
        <form class="label-create" method="post" action="<?= url('labels') ?>">
            <?= csrf_field() ?>
            <label class="visually-hidden" for="new-label">Label name</label>
            <input id="new-label" name="name" type="text" maxlength="40" placeholder="New label name" required value="<?= e(old('name')) ?>">
            <?= $swatches(Label::COLORS[0], 'New label color') ?>
            <button class="button button-primary" type="submit">Create label</button>
        </form>
<?php endif; ?>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col" class="num">Issues</th>
                        <th scope="col" class="hide-md">Last applied</th>
                        <th scope="col" class="hide-md">Created</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($labels as $label): ?>
<?php if ($canManage && $editing === $label->id): ?>
                    <tr class="is-editing">
                        <td colspan="5">
                            <form class="label-edit" method="post" action="<?= url('label/' . $label->id) ?>">
                                <?= csrf_field() ?>
                                <label class="visually-hidden" for="label-<?= $label->id ?>">Label name</label>
                                <input id="label-<?= $label->id ?>" name="name" type="text" maxlength="40" required value="<?= e($label->name) ?>" autofocus>
                                <?= $swatches($label->color, 'Color') ?>
                                <a class="button button-ghost" href="<?= url('labels') ?>">Cancel</a>
                                <button class="button button-primary" type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
<?php else: ?>
                    <tr>
                        <td><a class="table-link table-link-strong" href="<?= url('issues', ['label' => (string) $label->id]) ?>"><span class="dot" style="--dot: <?= e($label->color) ?>"></span><?= e($label->name) ?></a></td>
                        <td class="num"><?= $label->issueCount ?></td>
                        <td class="hide-md muted"><?= $label->lastAppliedAt ? e(relative_time($label->lastAppliedAt)) : '–' ?></td>
                        <td class="hide-md muted"><?= e($label->createdAt?->format('M j, Y') ?? '') ?></td>
                        <td class="cell-actions">
<?php if ($canManage): ?>
                            <a class="icon-button icon-button-sm" href="<?= url('labels', ['edit' => $label->id]) ?>" aria-label="Edit <?= e($label->name) ?>"><?= icon('pencil', 13) ?></a>
                            <form method="post" action="<?= url('label/' . $label->id . '/delete') ?>">
                                <?= csrf_field() ?>
                                <button class="icon-button icon-button-sm is-danger" type="submit" aria-label="Delete <?= e($label->name) ?>" data-confirm="Delete the label <?= e($label->name) ?>? It will be removed from <?= $label->issueCount ?> issues."><?= icon('trash', 13) ?></button>
                            </form>
<?php endif; ?>
                        </td>
                    </tr>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($labels === []): ?>
                    <tr><td colspan="5" class="table-empty">No labels yet.</td></tr>
<?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
