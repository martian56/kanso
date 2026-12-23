<div class="error-page">
    <span class="error-code"><?= (int) $status ?></span>
    <h1><?= e($title) ?></h1>
    <p class="muted"><?= e($message) ?></p>
    <div class="empty-actions">
        <a class="button button-primary" href="<?= url() ?>">Go to Kanso</a>
    </div>
</div>
