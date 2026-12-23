<?= $this->partial('admin-tabs', ['active' => 'workspaces']) ?>

<div class="page-scroll">
    <div class="page-content">
        <form class="admin-search" method="get" action="/" role="search">
            <input type="hidden" name="r" value="admin/workspaces">
            <?= icon('search', 14, 'muted') ?>
            <label class="visually-hidden" for="workspace-search">Search workspaces</label>
            <input id="workspace-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Search workspaces">
        </form>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Workspace</th>
                        <th scope="col" class="hide-md">Created by</th>
                        <th scope="col" class="num">Members</th>
                        <th scope="col" class="num">Projects</th>
                        <th scope="col" class="num">Issues</th>
                        <th scope="col" class="hide-md">Created</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($rows as $row): ?>
<?php $item = $row['workspace']; ?>
                    <tr>
                        <td>
                            <a class="table-link" href="<?= url('admin/workspace/' . $item->id) ?>">
                                <span class="workspace-badge" style="--workspace-hue: <?= $item->hue() ?>"><?= e($item->initial()) ?></span><?= e($item->name) ?>
                            </a>
                            <span class="cell-sub"><?= e($item->slug) ?></span>
                        </td>
                        <td class="hide-md muted"><?= e($row['creator'] ?? 'Deleted user') ?></td>
                        <td class="num"><?= $item->memberCount ?></td>
                        <td class="num"><?= $item->projectCount ?></td>
                        <td class="num"><?= $item->issueCount ?></td>
                        <td class="hide-md muted"><?= e($item->createdAt->format('M j, Y')) ?></td>
                    </tr>
<?php endforeach; ?>
<?php if ($rows === []): ?>
                    <tr><td colspan="6" class="table-empty">No workspaces found.</td></tr>
<?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
