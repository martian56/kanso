<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/src/bootstrap.php';

use Kanso\Core\Config;
use Kanso\Core\Database;

$root = dirname(__DIR__);
$options = array_slice($argv, 1);

if (in_array('--help', $options, true) || !in_array('--force', $options, true)) {
    fwrite(STDERR, <<<TEXT
    Usage: php bin/reset-db.php --force [--demo]

    Drops every Kanso table, recreates the schema from database/schema.sql
    and loads the statuses, priorities, roles and permissions.

      --force   required, confirms that all data will be deleted
      --demo    also loads the demo workspace (bin/seed-demo.php)

    TEXT);
    exit(in_array('--help', $options, true) ? 0 : 1);
}

$config = Config::fromEnvFile($root . '/.env');
date_default_timezone_set($config->get('APP_TIMEZONE', 'UTC'));

$db = new Database($config);
$database = $config->require('DB_NAME');
$started = microtime(true);

$db->runScript((string) file_get_contents($root . '/database/schema.sql'));

$tables = array_column($db->select('SHOW TABLES'), 'Tables_in_' . $database);
printf("Reset %s: %d tables recreated in %.1fs.\n", $database, count($tables), microtime(true) - $started);

if (in_array('--demo', $options, true)) {
    require __DIR__ . '/seed-demo.php';
}

echo "Register an account, then run php bin/make-superadmin.php <email> to give it access to the platform admin.\n";
