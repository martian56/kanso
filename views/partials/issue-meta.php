<?php

use Kanso\Support\Format;

$showProject = $showProject ?? true;
$dueState = $issue->dueState();
?>
<?php if ($issue->progress() !== null): ?>
<span class="chip chip-progress" title="<?= $issue->childDoneCount ?> of <?= $issue->childCount ?> sub-issues done">
    <span class="progress-ring" style="--progress: <?= $issue->progress() ?>"></span><?= $issue->childDoneCount ?>/<?= $issue->childCount ?>
</span>
<?php endif; ?>
<?php foreach ($issue->labels() as $label): ?>
<span class="chip"><span class="dot" style="--dot: <?= e($label->color) ?>"></span><?= e($label->name) ?></span>
<?php endforeach; ?>
<?php if ($showProject): ?>
<span class="chip chip-project"><span class="project-icon" style="--project-color: <?= e($issue->projectColor) ?>"><?= icon('box', 12) ?></span><?= e($issue->projectName) ?></span>
<?php endif; ?>
<?php if ($issue->dueDate !== null): ?>
<span class="chip chip-due<?= $dueState ? ' is-' . $dueState : '' ?>" title="Due <?= e($issue->dueDate->format('l, F j, Y')) ?>"><?= icon($dueState === 'overdue' ? 'alert' : 'calendar', 12) ?><?= e(Format::dueLabel($issue->dueDate)) ?></span>
<?php endif; ?>
