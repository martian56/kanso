<header class="page-header">
    <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
    <nav class="breadcrumb" aria-label="Breadcrumb"><span class="breadcrumb-current">Projects</span></nav>
    <div class="page-header-actions">
<?php if (can('projects.manage')): ?>
        <a class="button button-ghost" href="<?= url('projects/new') ?>"><?= icon('plus', 14) ?>New project</a>
<?php endif; ?>
    </div>
</header>

<div class="page-scroll">
<?php if ($projects === []): ?>
    <?= $this->partial('empty', ['icon' => 'box', 'heading' => 'Projects', 'text' => 'Projects group related issues, like Studies, Work or Home. Each project has a short identifier used in issue IDs.', 'actionUrl' => can('projects.manage') ? url('projects/new') : null, 'actionLabel' => 'Create project']) ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table data-table-flush">
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Identifier</th>
                    <th scope="col" class="num">Open</th>
                    <th scope="col" class="num">Issues</th>
                    <th scope="col">Progress</th>
                    <th scope="col" class="hide-md">Created</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($projects as $item): ?>
                <tr>
                    <td>
                        <a class="table-link table-link-strong" href="<?= url('project/' . $item->identifier) ?>">
                            <span class="project-icon" style="--project-color: <?= e($item->color) ?>"><?= icon('box', 15) ?></span><?= e($item->name) ?>
                        </a>
<?php if ($item->description): ?>
                        <div class="cell-sub"><?= e($item->description) ?></div>
<?php endif; ?>
                    </td>
                    <td><span class="key-badge"><?= e($item->identifier) ?></span></td>
                    <td class="num"><?= $item->openCount ?></td>
                    <td class="num"><?= $item->issueCount ?></td>
                    <td>
                        <span class="progress-inline">
                            <span class="progress-ring" style="--progress: <?= $item->progress() ?>"></span>
                            <?= $item->progress() ?>%
                        </span>
                    </td>
                    <td class="hide-md muted"><?= e($item->createdAt->format('M j, Y')) ?></td>
                    <td class="cell-actions">
<?php if (can('projects.manage')): ?>
                        <a class="icon-button icon-button-sm" href="<?= url('project/' . $item->identifier . '/edit') ?>" aria-label="Edit <?= e($item->name) ?>"><?= icon('pencil', 13) ?></a>
<?php endif; ?>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</div>
