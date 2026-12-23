<?= $this->partial('admin-tabs', ['active' => 'users']) ?>

<div class="page-scroll">
    <div class="page-content">
        <form class="admin-search" method="get" action="/" role="search">
            <input type="hidden" name="r" value="admin/users">
            <?= icon('search', 14, 'muted') ?>
            <label class="visually-hidden" for="user-search">Search users</label>
            <input id="user-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Search by name or email">
        </form>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">User</th>
                        <th scope="col" class="num">Workspaces</th>
                        <th scope="col" class="num hide-md">Issues created</th>
                        <th scope="col" class="num hide-md">Open assigned</th>
                        <th scope="col" class="hide-md">Last login</th>
                        <th scope="col" class="hide-md">Joined</th>
                        <th scope="col">Platform role</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($rows as $row): ?>
<?php $member = $row['user']; $isSelf = $member->id === $user->id; ?>
                    <tr class="<?= $member->isActive ? '' : 'is-muted' ?>">
                        <td>
                            <span class="cell-user">
                                <?= $member->avatar(24) ?>
                                <span><strong><?= e($member->name) ?></strong><?= $isSelf ? ' <span class="muted">(you)</span>' : '' ?><span class="cell-sub"><?= e($member->email) ?></span></span>
                            </span>
                        </td>
                        <td class="num"><?= $row['workspaces'] ?></td>
                        <td class="num hide-md"><?= $row['created'] ?></td>
                        <td class="num hide-md"><?= $row['assigned'] ?></td>
                        <td class="hide-md muted"><?= $member->lastLoginAt ? e(relative_time($member->lastLoginAt)) : 'Never' ?></td>
                        <td class="hide-md muted"><?= e($member->createdAt->format('M j, Y')) ?></td>
                        <td>
<?php if (!$isSelf): ?>
                            <form method="post" action="<?= url('admin/user/' . $member->id . '/superadmin') ?>">
                                <?= csrf_field() ?>
                                <button class="role-toggle<?= $member->isSuperadmin ? ' is-on' : '' ?>" type="submit" aria-label="<?= $member->isSuperadmin ? 'Remove superadmin from' : 'Make superadmin' ?> <?= e($member->name) ?>">
                                    <?= icon('shield', 12) ?><?= $member->isSuperadmin ? 'Superadmin' : 'User' ?>
                                </button>
                            </form>
<?php else: ?>
                            <span class="role-toggle is-on is-static"><?= icon('shield', 12) ?>Superadmin</span>
<?php endif; ?>
                        </td>
                        <td>
<?php if (!$isSelf): ?>
                            <form method="post" action="<?= url('admin/user/' . $member->id . '/status') ?>">
                                <?= csrf_field() ?>
                                <button class="status-toggle<?= $member->isActive ? ' is-on' : '' ?>" type="submit" aria-label="<?= $member->isActive ? 'Deactivate' : 'Reactivate' ?> <?= e($member->name) ?>">
                                    <span class="dot"></span><?= $member->isActive ? 'Active' : 'Deactivated' ?>
                                </button>
                            </form>
<?php else: ?>
                            <span class="status-toggle is-on is-static"><span class="dot"></span>Active</span>
<?php endif; ?>
                        </td>
                    </tr>
<?php endforeach; ?>
<?php if ($rows === []): ?>
                    <tr><td colspan="8" class="table-empty">No users match “<?= e($search) ?>”.</td></tr>
<?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
