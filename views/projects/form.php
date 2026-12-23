<?php

use Kanso\Domain\Project;

$isEdit = $project !== null;
$action = $isEdit ? url('project/' . $project->identifier) : url('projects');
$selectedColor = old('color', $project?->color ?? Project::COLORS[0]);
?>
<header class="page-header">
    <button class="icon-button sidebar-toggle" type="button" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar"><?= icon('menu', 16) ?></button>
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= url('projects') ?>">Projects</a>
        <?= icon('chevron-right', 12, 'muted') ?>
        <span class="breadcrumb-current"><?= $isEdit ? e($project->name) : 'New project' ?></span>
    </nav>
</header>

<div class="page-scroll">
    <div class="page-narrow">
<?php if ($onboarding): ?>
        <div class="onboarding">
            <h1>Create your first project</h1>
            <p class="muted">A project groups related issues, like <em>Studies</em>, <em>Work</em> or <em>Home</em>. Its identifier prefixes every issue ID, so a project called Martian gives issues MAR-1, MAR-2 and so on.</p>
        </div>
<?php else: ?>
        <h1 class="settings-title"><?= $isEdit ? 'Project settings' : 'New project' ?></h1>
<?php endif; ?>

        <form class="form-card" method="post" action="<?= $action ?>" data-project-form>
            <?= csrf_field() ?>
            <div class="field-grid field-grid-name">
                <div class="field">
                    <label for="name">Name</label>
                    <input id="name" name="name" type="text" maxlength="60" required value="<?= e(old('name', $project?->name ?? '')) ?>" placeholder="e.g. Studies" autofocus data-identifier-source>
                </div>
                <div class="field">
                    <label for="identifier">Identifier</label>
                    <input id="identifier" name="identifier" type="text" maxlength="5" value="<?= e(old('identifier', $project?->identifier ?? '')) ?>" placeholder="STU" pattern="[A-Za-z][A-Za-z0-9]{1,4}" autocomplete="off" data-identifier-target<?= $isEdit ? ' data-touched' : '' ?> aria-describedby="identifier-hint">
                </div>
            </div>
            <p class="hint" id="identifier-hint">Used in issue IDs, like <strong data-identifier-preview><?= e(($project?->identifier ?? 'STU') . '-1') ?></strong>. Changing it renames every issue ID in the project.</p>
            <fieldset class="field">
                <legend>Color</legend>
                <div class="swatches">
<?php foreach (Project::COLORS as $color): ?>
                    <label class="swatch" style="--swatch: <?= e($color) ?>">
                        <input type="radio" name="color" value="<?= e($color) ?>"<?= $selectedColor === $color ? ' checked' : '' ?>>
                        <span class="visually-hidden"><?= e($color) ?></span>
                    </label>
<?php endforeach; ?>
                </div>
            </fieldset>
            <div class="field">
                <label for="description">Description <span class="muted">(optional)</span></label>
                <input id="description" name="description" type="text" maxlength="255" value="<?= e(old('description', $project?->description ?? '')) ?>" placeholder="What is this project about?">
            </div>
            <div class="form-actions">
                <a class="button button-ghost" href="<?= url($isEdit ? 'project/' . $project->identifier : 'projects') ?>">Cancel</a>
                <button class="button button-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create project' ?></button>
            </div>
        </form>

<?php if ($isEdit): ?>
        <section class="danger-zone" aria-labelledby="danger-heading">
            <h2 id="danger-heading">Delete project</h2>
            <p class="muted">This permanently deletes <?= e($project->name) ?> and its <?= $project->issueCount ?> <?= $project->issueCount === 1 ? 'issue' : 'issues' ?>. Type <strong><?= e($project->identifier) ?></strong> to confirm.</p>
            <form class="inline-form" method="post" action="<?= url('project/' . $project->identifier . '/delete') ?>">
                <?= csrf_field() ?>
                <label class="visually-hidden" for="confirm">Type the identifier to confirm</label>
                <input id="confirm" name="confirm" type="text" maxlength="5" autocomplete="off" placeholder="<?= e($project->identifier) ?>" required>
                <button class="button button-danger" type="submit">Delete project</button>
            </form>
        </section>
<?php endif; ?>
    </div>
</div>
