<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? 'Summary') . ' · Kanso') ?></title>
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <link rel="stylesheet" href="<?= asset('css/print.css') ?>">
</head>
<body>
<?= $content ?>
<script src="<?= asset('js/print.js') ?>"></script>
</body>
</html>
