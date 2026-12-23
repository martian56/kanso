<header class="page-header">
    <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
    <nav class="breadcrumb" aria-label="Breadcrumb"><span class="breadcrumb-current">Insights</span></nav>
    <div class="page-header-actions">
<?php if (can('export.data')): ?>
        <a class="button button-ghost" href="<?= url('issues/print', $filter->toQuery(['project' => $selectedProject?->identifier])) ?>" target="_blank" rel="noopener"><?= icon('printer', 14) ?><span class="hide-sm">Printable report</span></a>
<?php endif; ?>
    </div>
</header>

<div class="page-scroll">
    <div class="page-content">
        <form class="insight-filters" method="get" action="/">
            <input type="hidden" name="r" value="insights">
            <label class="field">
                <span>From</span>
                <input type="date" name="from" value="<?= e($filter->createdFrom) ?>" aria-label="From" data-placeholder="Any date">
            </label>
            <label class="field">
                <span>To</span>
                <input type="date" name="to" value="<?= e($filter->createdTo) ?>" aria-label="To" data-placeholder="Any date">
            </label>
            <label class="field">
                <span>Project</span>
                <select name="project" aria-label="Project">
                    <option value="">All projects</option>
<?php foreach ($workspaceProjects as $option): ?>
                    <option value="<?= e($option->identifier) ?>"<?= $selectedProject?->id === $option->id ? ' selected' : '' ?>><?= e($option->name) ?></option>
<?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span>Status</span>
                <select name="status" aria-label="Status">
                    <option value="">All statuses</option>
<?php foreach ($statuses as $status): ?>
                    <option value="<?= $status->id ?>"<?= $filter->statusIds === [$status->id] ? ' selected' : '' ?>><?= e($status->name) ?></option>
<?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span>Priority</span>
                <select name="priority" aria-label="Priority">
                    <option value="">All priorities</option>
<?php foreach ($priorities as $priority): ?>
                    <option value="<?= $priority->id ?>"<?= $filter->priorityIds === [$priority->id] ? ' selected' : '' ?>><?= e($priority->name) ?></option>
<?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span>Label</span>
                <select name="label" aria-label="Label">
                    <option value="">All labels</option>
<?php foreach ($workspaceLabels as $label): ?>
                    <option value="<?= $label->id ?>"<?= $filter->labelIds === [$label->id] ? ' selected' : '' ?>><?= e($label->name) ?></option>
<?php endforeach; ?>
                </select>
            </label>
            <div class="insight-filter-actions">
                <button class="button button-primary" type="submit">Apply</button>
                <a class="button button-ghost" href="<?= url('insights') ?>">Reset</a>
            </div>
        </form>

        <section class="stats" aria-label="Summary">
            <div class="stat"><span class="stat-label">Issues in scope</span><span class="stat-value"><?= $summary['total'] ?></span><span class="stat-hint"><?= $summary['canceled'] ?> canceled</span></div>
            <div class="stat"><span class="stat-label">Open</span><span class="stat-value"><?= $summary['open'] ?></span><span class="stat-hint"><?= $summary['in_progress'] ?> in progress</span></div>
            <div class="stat"><span class="stat-label">Completed</span><span class="stat-value"><?= $summary['completed'] ?></span><span class="stat-hint">of <?= $summary['total'] - $summary['canceled'] ?> in scope</span></div>
            <div class="stat"><span class="stat-label">Completion rate</span><span class="stat-value"><?= $summary['completion_rate'] ?><small>%</small></span><div class="meter" role="img" aria-label="<?= $summary['completion_rate'] ?> percent complete"><span style="--w: <?= $summary['completion_rate'] ?>%"></span></div></div>
            <div class="stat<?= $summary['overdue'] > 0 ? ' is-alert' : '' ?>"><span class="stat-label">Overdue</span><span class="stat-value"><?= $summary['overdue'] ?></span><span class="stat-hint">Avg cycle <?= $summary['avg_cycle_days'] !== null ? e($summary['avg_cycle_days']) . ' days' : '–' ?></span></div>
        </section>

        <div class="chart-grid">
            <section class="panel chart-panel chart-wide">
                <header class="panel-header"><h2>Monthly productivity</h2><span class="muted">Created and completed per month</span></header>
                <div class="chart-box chart-box-lg"><canvas id="chart-monthly" role="img" aria-label="Line chart of issues created and completed per month"></canvas></div>
            </section>
            <section class="panel chart-panel">
                <header class="panel-header"><h2>By status</h2></header>
                <div class="chart-box"><canvas id="chart-status" role="img" aria-label="Doughnut chart of issues by status"></canvas></div>
            </section>
            <section class="panel chart-panel">
                <header class="panel-header"><h2>By priority</h2></header>
                <div class="chart-box"><canvas id="chart-priority" role="img" aria-label="Bar chart of issues by priority"></canvas></div>
            </section>
            <section class="panel chart-panel">
                <header class="panel-header"><h2>By project</h2><span class="muted">Completed vs open</span></header>
                <div class="chart-box"><canvas id="chart-project" role="img" aria-label="Stacked bar chart of completed and open issues per project"></canvas></div>
            </section>
            <section class="panel chart-panel">
                <header class="panel-header"><h2>By label</h2></header>
                <div class="chart-box"><canvas id="chart-label" role="img" aria-label="Bar chart of issues per label"></canvas></div>
            </section>
        </div>

        <section class="panel" aria-labelledby="progress-heading">
            <header class="panel-header"><h2 id="progress-heading">Project progress</h2></header>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th scope="col">Project</th><th scope="col" class="num">Issues</th><th scope="col" class="num">Open</th><th scope="col" class="num">Completed</th><th scope="col">Progress</th></tr></thead>
                    <tbody>
<?php foreach ($byProject as $row): ?>
<?php $rowProgress = (int) $row['total'] > 0 ? (int) round((int) $row['completed'] / (int) $row['total'] * 100) : 0; ?>
                        <tr>
                            <td><a class="table-link" href="<?= url('project/' . $row['identifier']) ?>"><span class="project-icon" style="--project-color: <?= e($row['color']) ?>"><?= icon('box', 13) ?></span><?= e($row['name']) ?></a></td>
                            <td class="num"><?= (int) $row['total'] ?></td>
                            <td class="num"><?= (int) $row['open'] ?></td>
                            <td class="num"><?= (int) $row['completed'] ?></td>
                            <td><div class="meter meter-inline"><span style="--w: <?= $rowProgress ?>%; --c: <?= e($row['color']) ?>"></span></div><span class="meter-value"><?= $rowProgress ?>%</span></td>
                        </tr>
<?php endforeach; ?>
<?php if ($byProject === []): ?>
                        <tr><td colspan="5" class="table-empty">No issues match these filters.</td></tr>
<?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
<script type="application/json" id="chart-data"><?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
