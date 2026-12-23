<?= $this->partial('admin-tabs', ['active' => 'overview']) ?>

<div class="page-scroll">
    <div class="page-content">
        <section class="stats" aria-label="Platform numbers">
            <a class="stat" href="<?= url('admin/users') ?>"><span class="stat-label">Users</span><span class="stat-value"><?= $totals['users'] ?></span><span class="stat-hint"><?= $totals['new_users'] ?> joined in the last 30 days</span></a>
            <a class="stat" href="<?= url('admin/workspaces') ?>"><span class="stat-label">Workspaces</span><span class="stat-value"><?= $totals['workspaces'] ?></span><span class="stat-hint"><?= $totals['weekly_active'] ?> <?= $totals['weekly_active'] === 1 ? 'user' : 'users' ?> active this week</span></a>
            <div class="stat"><span class="stat-label">Projects</span><span class="stat-value"><?= $totals['projects'] ?></span><span class="stat-hint">Across all workspaces</span></div>
            <div class="stat"><span class="stat-label">Issues</span><span class="stat-value"><?= $totals['issues'] ?></span><span class="stat-hint"><?= $totals['completed'] ?> completed</span></div>
            <div class="stat"><span class="stat-label">Comments</span><span class="stat-value"><?= $totals['comments'] ?></span><span class="stat-hint"><?= $totals['active_users'] ?> <?= $totals['active_users'] === 1 ? 'account' : 'accounts' ?> enabled</span></div>
        </section>

        <div class="chart-grid">
            <section class="panel chart-panel chart-wide">
                <header class="panel-header"><h2>Growth</h2><span class="muted">New users and issues per month</span></header>
                <div class="chart-box chart-box-lg"><canvas id="chart-admin-growth" role="img" aria-label="Bar chart of new users and issues per month"></canvas></div>
            </section>
        </div>

        <div class="split">
            <section class="panel" aria-labelledby="new-workspaces-heading">
                <header class="panel-header"><h2 id="new-workspaces-heading">Newest workspaces</h2><a class="link-muted" href="<?= url('admin/workspaces') ?>">View all</a></header>
                <ul class="compact-list">
<?php foreach ($recentWorkspaces as $row): ?>
<?php $item = $row['workspace']; ?>
                    <li>
                        <span class="workspace-badge" style="--workspace-hue: <?= $item->hue() ?>"><?= e($item->initial()) ?></span>
                        <a class="compact-main" href="<?= url('admin/workspace/' . $item->id) ?>"><?= e($item->name) ?></a>
                        <span class="muted"><?= $item->memberCount ?> <?= $item->memberCount === 1 ? 'member' : 'members' ?> · <?= $item->issueCount ?> issues</span>
                    </li>
<?php endforeach; ?>
                </ul>
            </section>
            <section class="panel" aria-labelledby="new-users-heading">
                <header class="panel-header"><h2 id="new-users-heading">Newest users</h2><a class="link-muted" href="<?= url('admin/users') ?>">View all</a></header>
                <ul class="compact-list">
<?php foreach ($recentUsers as $row): ?>
<?php $member = $row['user']; ?>
                    <li>
                        <?= $member->avatar(24) ?>
                        <span class="compact-main"><?= e($member->name) ?> <span class="muted"><?= e($member->email) ?></span></span>
                        <span class="muted"><?= e(relative_time($member->createdAt)) ?></span>
                    </li>
<?php endforeach; ?>
                </ul>
            </section>
        </div>
    </div>
</div>
<script type="application/json" id="chart-data"><?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
