<?php

use Kanso\Domain\Role;

$canManage = true;
?>
<?= $this->partial('admin-tabs', ['active' => 'roles']) ?>

<div class="page-scroll">
    <div class="page-content">
        <p class="muted page-lead">Every workspace member has one of these roles, and the role decides what they can do inside that workspace. Every route and button checks these permissions on the server. Admins always keep member and workspace management, so no workspace can lock itself out.</p>

        <form method="post" action="<?= url('admin/roles') ?>">
            <?= csrf_field() ?>
            <div class="table-wrap">
                <table class="data-table matrix">
                    <thead>
                        <tr>
                            <th scope="col">Permission</th>
<?php foreach ($roles as $role): ?>
                            <th scope="col" class="matrix-role">
                                <span class="role-badge role-<?= e($role->slug) ?>"><?= e($role->name) ?></span>
                                <span class="cell-sub"><?= $memberCounts[$role->id] ?? 0 ?> <?= ($memberCounts[$role->id] ?? 0) === 1 ? 'membership' : 'memberships' ?></span>
                            </th>
<?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
<?php foreach ($permissions as $permission): ?>
                        <tr>
                            <th scope="row">
                                <code><?= e($permission['slug']) ?></code>
                                <span class="cell-sub"><?= e($permission['description']) ?></span>
                            </th>
<?php foreach ($roles as $role): ?>
<?php
    $granted = isset($matrix[$role->id][(int) $permission['id']]);
    $locked = !$canManage || ($role->isAdmin() && in_array($permission['slug'], Role::PROTECTED_ADMIN_PERMISSIONS, true));
?>
                            <td class="matrix-cell">
                                <label class="checkbox">
                                    <input type="checkbox" name="grants[<?= $role->id ?>][]" value="<?= (int) $permission['id'] ?>"<?= $granted ? ' checked' : '' ?><?= $locked ? ' disabled' : '' ?>>
                                    <span class="visually-hidden"><?= e($role->name) ?>: <?= e($permission['slug']) ?></span>
                                </label>
<?php if ($locked && $granted && $canManage): ?>
                                <input type="hidden" name="grants[<?= $role->id ?>][]" value="<?= (int) $permission['id'] ?>">
<?php endif; ?>
                            </td>
<?php endforeach; ?>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>
<?php if ($canManage): ?>
            <div class="form-actions">
                <button class="button button-primary" type="submit">Save permissions</button>
            </div>
<?php endif; ?>
        </form>
    </div>
</div>
