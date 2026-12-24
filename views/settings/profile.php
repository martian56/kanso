<?php

use Kanso\Support\Avatar;

?>
<header class="page-header">
    <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
    <nav class="breadcrumb" aria-label="Breadcrumb"><span class="breadcrumb-current">Settings</span></nav>
</header>

<div class="page-scroll">
    <div class="page-narrow settings">
        <h1 class="settings-title">Profile</h1>

        <form class="settings-card" method="post" action="<?= url('settings/avatar') ?>" data-remote data-auto-submit>
            <?= csrf_field() ?>
            <fieldset class="settings-row settings-row-stack avatar-field">
                <legend class="settings-row-text">
                    <span class="settings-label">Avatar</span>
                    <span class="settings-description">Pick the one that feels like you. It shows next to your comments and in the sidebar.</span>
                </legend>
                <div class="avatar-picker">
<?php foreach (Avatar::keys() as $avatarKey): ?>
                    <label class="avatar-option" title="<?= e(Avatar::label($avatarKey)) ?>">
                        <input type="radio" name="avatar" value="<?= e($avatarKey) ?>"<?= $user->avatar === $avatarKey ? ' checked' : '' ?>>
                        <?= Avatar::render($avatarKey, 40) ?>
                        <span class="visually-hidden"><?= e(Avatar::label($avatarKey)) ?></span>
                    </label>
<?php endforeach; ?>
                </div>
                <noscript><button class="button button-sm" type="submit">Save avatar</button></noscript>
            </fieldset>
        </form>

        <form class="settings-card settings-card-spaced" method="post" action="<?= url('settings/profile') ?>">
            <?= csrf_field() ?>
            <div class="settings-row">
                <label class="settings-row-text" for="name"><span class="settings-label">Full name</span></label>
                <input id="name" name="name" type="text" maxlength="80" required value="<?= e(old('name', $user->name)) ?>" autocomplete="name">
            </div>
            <div class="settings-row">
                <label class="settings-row-text" for="email"><span class="settings-label">Email</span><span class="settings-description">Used to log in and for password resets</span></label>
                <input id="email" name="email" type="email" maxlength="190" required value="<?= e(old('email', $user->email)) ?>" autocomplete="email">
            </div>
            <div class="settings-row">
                <label class="settings-row-text" for="profile_current_password"><span class="settings-label">Current password</span><span class="settings-description">Only needed when you change your email</span></label>
                <input id="profile_current_password" name="current_password" type="password" autocomplete="current-password">
            </div>
            <div class="settings-row settings-row-end">
                <button class="button button-primary" type="submit">Save profile</button>
            </div>
        </form>

        <h2 class="settings-subtitle">Password</h2>
        <form class="settings-card" method="post" action="<?= url('settings/password') ?>">
            <?= csrf_field() ?>
            <div class="settings-row">
                <label class="settings-row-text" for="current_password"><span class="settings-label">Current password</span></label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
            </div>
            <div class="settings-row">
                <label class="settings-row-text" for="password"><span class="settings-label">New password</span><span class="settings-description">At least 8 characters, with a letter and a number</span></label>
                <input id="password" name="password" type="password" minlength="8" maxlength="72" required autocomplete="new-password">
            </div>
            <div class="settings-row">
                <label class="settings-row-text" for="password_confirmation"><span class="settings-label">Confirm new password</span></label>
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72" required autocomplete="new-password">
            </div>
            <div class="settings-row settings-row-end">
                <button class="button button-primary" type="submit">Change password</button>
            </div>
        </form>

        <h2 class="settings-subtitle">Workspaces</h2>
        <div class="settings-card">
<?php foreach ($userWorkspaces as $membership): ?>
            <div class="settings-row">
                <div class="settings-row-text">
                    <span class="settings-label workspace-line"><span class="workspace-badge workspace-badge-sm" style="--workspace-hue: <?= $membership->hue() ?>"><?= e($membership->initial()) ?></span><?= e($membership->name) ?></span>
                    <span class="settings-description"><?= $membership->memberCount ?> <?= $membership->memberCount === 1 ? 'member' : 'members' ?><?= $currentWorkspace && $currentWorkspace->id === $membership->id ? ' · current workspace' : '' ?></span>
                </div>
                <span class="role-badge role-<?= e($membership->role?->slug ?? 'viewer') ?>"><?= e($membership->role?->name ?? '') ?></span>
            </div>
<?php endforeach; ?>
<?php if ($currentWorkspace !== null): ?>
            <div class="settings-row settings-row-stack">
                <span class="settings-label">Your permissions in <?= e($currentWorkspace->name) ?></span>
                <div class="permission-list">
<?php foreach ($permissions as $permission): ?>
                    <code><?= e($permission) ?></code>
<?php endforeach; ?>
                </div>
            </div>
<?php endif; ?>
            <div class="settings-row">
                <div class="settings-row-text"><span class="settings-label">Member since</span></div>
                <span class="muted"><?= e($user->createdAt->format('F j, Y')) ?></span>
            </div>
        </div>
    </div>
</div>
