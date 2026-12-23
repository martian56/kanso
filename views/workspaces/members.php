<?php $canManage = can('members.manage'); ?>
<header class="page-header">
    <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <span class="workspace-badge workspace-badge-sm" style="--workspace-hue: <?= $currentWorkspace->hue() ?>"><?= e($currentWorkspace->initial()) ?></span>
        <span><?= e($currentWorkspace->name) ?></span>
        <?= icon('chevron-right', 12, 'muted') ?>
        <span class="breadcrumb-current">Members</span>
    </nav>
</header>

<div class="page-scroll">
    <div class="page-content page-content-md">
        <div class="settings-heading">
            <div>
                <h1 class="settings-title">Members</h1>
                <p class="muted">Everyone here can see this workspace. Their role decides what they can change.</p>
            </div>
        </div>

<?php if ($canManage): ?>
        <form class="invite-form" method="post" action="<?= url('members') ?>">
            <?= csrf_field() ?>
            <label class="visually-hidden" for="invite-email">Email address</label>
            <input id="invite-email" name="email" type="email" required maxlength="190" placeholder="colleague@example.com" value="<?= e(old('email')) ?>">
            <label class="visually-hidden" for="invite-role">Role</label>
            <select id="invite-role" name="role_id" aria-label="Role" data-trigger="chip-button">
<?php foreach ($roles as $role): ?>
                <option value="<?= $role->id ?>"<?= $role->slug === 'member' ? ' selected' : '' ?>><?= e($role->name) ?></option>
<?php endforeach; ?>
            </select>
            <button class="button button-primary" type="submit"><?= icon('plus', 14) ?>Invite</button>
        </form>
        <p class="hint invite-hint">People who already have a Kanso account are added right away. Others get an email with a link to join, valid for 7 days.</p>
<?php if (is_string($inviteLink)): ?>
        <div class="banner banner-accent">
            <?= icon('link', 15) ?>
            <span>Invitation link, in case the email does not arrive:</span>
            <code class="invite-link"><?= e($inviteLink) ?></code>
            <button class="button button-sm" type="button" data-copy="<?= e($inviteLink) ?>">Copy</button>
        </div>
<?php endif; ?>
<?php endif; ?>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col" class="num hide-md">Open issues</th>
                        <th scope="col" class="hide-md">Joined</th>
                        <th scope="col">Role</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($members as $member): ?>
<?php $isSelf = $member->user->id === $user->id; ?>
                    <tr>
                        <td>
                            <span class="cell-user">
                                <?= $member->user->avatar(28) ?>
                                <span><strong><?= e($member->user->name) ?></strong><?= $isSelf ? ' <span class="muted">(you)</span>' : '' ?><span class="cell-sub"><?= e($member->user->email) ?></span></span>
                            </span>
                        </td>
                        <td class="num hide-md"><a class="link-muted" href="<?= url('issues', ['assignee' => (string) $member->user->id]) ?>"><?= $member->assignedOpenCount ?></a></td>
                        <td class="hide-md muted"><?= e($member->joinedAt->format('M j, Y')) ?></td>
                        <td>
<?php if ($canManage && !$isSelf): ?>
                            <form method="post" action="<?= url('member/' . $member->user->id . '/role') ?>" data-auto-submit>
                                <?= csrf_field() ?>
                                <label class="visually-hidden" for="role-<?= $member->user->id ?>">Role for <?= e($member->user->name) ?></label>
                                <select id="role-<?= $member->user->id ?>" name="role_id" aria-label="Role for <?= e($member->user->name) ?>" data-trigger="chip-button">
<?php foreach ($roles as $role): ?>
                                    <option value="<?= $role->id ?>"<?= $role->id === $member->role->id ? ' selected' : '' ?>><?= e($role->name) ?></option>
<?php endforeach; ?>
                                </select>
                                <noscript><button class="button button-sm" type="submit">Save</button></noscript>
                            </form>
<?php else: ?>
                            <span class="role-badge role-<?= e($member->role->slug) ?>"><?= e($member->role->name) ?></span>
<?php endif; ?>
                        </td>
                        <td class="cell-actions">
<?php if ($isSelf): ?>
                            <form method="post" action="<?= url('workspace/leave') ?>">
                                <?= csrf_field() ?>
                                <button class="button button-ghost button-sm" type="submit" data-confirm="Leave <?= e($currentWorkspace->name) ?>? You will lose access to its projects and issues.">Leave</button>
                            </form>
<?php elseif ($canManage): ?>
                            <form method="post" action="<?= url('member/' . $member->user->id . '/remove') ?>">
                                <?= csrf_field() ?>
                                <button class="icon-button icon-button-sm is-danger" type="submit" aria-label="Remove <?= e($member->user->name) ?>" data-confirm="Remove <?= e($member->user->name) ?> from <?= e($currentWorkspace->name) ?>? Their issues will be unassigned."><?= icon('x', 13) ?></button>
                            </form>
<?php endif; ?>
                        </td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>

<?php if ($canManage && $invitations !== []): ?>
        <h2 class="settings-subtitle">Pending invitations</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th scope="col">Email</th><th scope="col">Role</th><th scope="col" class="hide-md">Invited by</th><th scope="col">Expires</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
<?php foreach ($invitations as $invitation): ?>
                    <tr class="<?= $invitation->isExpired() ? 'is-muted' : '' ?>">
                        <td><?= e($invitation->email) ?></td>
                        <td><span class="role-badge role-<?= e($invitation->role->slug) ?>"><?= e($invitation->role->name) ?></span></td>
                        <td class="hide-md muted"><?= e($invitation->invitedByName ?? '–') ?></td>
                        <td class="muted"><?= $invitation->isExpired() ? 'Expired' : e($invitation->expiresAt->format('M j')) ?></td>
                        <td class="cell-actions">
                            <form method="post" action="<?= url('invitation/' . $invitation->id . '/revoke') ?>">
                                <?= csrf_field() ?>
                                <button class="button button-ghost button-sm" type="submit">Revoke</button>
                            </form>
                        </td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
<?php endif; ?>
    </div>
</div>
