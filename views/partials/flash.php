<?php

use Kanso\Core\App;

$flashes = App::instance()->session()->flashes();
$icons = ['success' => 'check', 'error' => 'alert', 'info' => 'bell'];
?>
<div class="toasts" id="toasts" aria-live="polite" aria-atomic="false">
<?php foreach ($flashes as $type => $messages): ?>
<?php foreach ($messages as $message): ?>
    <div class="toast toast-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
        <?= icon($icons[$type] ?? 'bell', 15) ?>
        <span><?= e($message) ?></span>
    </div>
<?php endforeach; ?>
<?php endforeach; ?>
</div>
