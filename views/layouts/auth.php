<?php

use Kanso\Support\Icon;

$pageTitle = isset($title) ? $title . ' · Kanso' : 'Kanso';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#08080a">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://rsms.me">
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <link rel="stylesheet" href="<?= asset('css/kanso.css') ?>">
</head>
<body class="auth-body">
<?= Icon::sprite() ?>
<main class="auth" id="main">
    <a class="auth-logo" href="<?= url() ?>" aria-label="Kanso home"><?= Icon::logo(36) ?></a>
<?= $content ?>
</main>
<?= $this->partial('flash') ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="<?= asset('js/kanso.js') ?>"></script>
</body>
</html>
