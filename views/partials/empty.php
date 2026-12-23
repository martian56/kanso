<div class="empty-state">
    <div class="empty-illustration"><?= icon($icon ?? 'layers', 56) ?></div>
    <h2><?= e($heading) ?></h2>
    <p><?= e($text) ?></p>
<?php if (!empty($actionUrl)): ?>
    <div class="empty-actions">
        <a class="button button-primary" href="<?= e($actionUrl) ?>"<?= !empty($actionAttribute) ? ' ' . $actionAttribute : '' ?>><?= e($actionLabel) ?></a>
<?php if (!empty($secondaryUrl)): ?>
        <a class="button" href="<?= e($secondaryUrl) ?>"><?= e($secondaryLabel) ?></a>
<?php endif; ?>
    </div>
<?php endif; ?>
</div>
