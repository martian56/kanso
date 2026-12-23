<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/src/bootstrap.php';

use Kanso\Core\Config;
use Kanso\Core\Database;
use Kanso\Repository\UserRepository;

$email = $argv[1] ?? '';

if ($email === '') {
    fwrite(STDERR, "Usage: php bin/make-superadmin.php user@example.com\n");
    exit(1);
}

$config = Config::fromEnvFile(dirname(__DIR__) . '/.env');
date_default_timezone_set($config->get('APP_TIMEZONE', 'UTC'));

$db = new Database($config);
$users = new UserRepository($db);
$user = $users->findByEmail($email);

if ($user === null) {
    fwrite(STDERR, "No account uses {$email}. Register it in the app first.\n");
    exit(1);
}

$users->setSuperadmin($user->id, true);
$users->setActive($user->id, true);

echo "{$user->name} <{$user->email}> is now a platform superadmin.\n";
