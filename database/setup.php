<?php

/**
 * Creates the tables and loads the seed data into the configured database,
 * but only if the `researchers` table doesn't exist yet. Safe to run on every start.
 *
 *   php database/setup.php
 *
 * The Docker image runs this automatically before starting Apache when
 * DB_AUTO_SETUP=true, so on Railway the database fills itself on first deploy.
 * It strips the DROP/CREATE DATABASE and USE lines from schema.sql, because hosted
 * databases (like Railway's) give you one existing database to work in.
 */

declare(strict_types=1);

use App\Helpers\Env;

require __DIR__ . '/../vendor/autoload.php';

if (file_exists(__DIR__ . '/../.env')) {
    Dotenv\Dotenv::createImmutable(__DIR__ . '/..')->load();
}

mysqli_report(MYSQLI_REPORT_OFF);

$host = (string) Env::get('DB_HOST', '127.0.0.1');
$port = (int) Env::get('DB_PORT', '3306');
$name = (string) Env::get('DB_NAME', 'med_researchers');
$user = (string) Env::get('DB_USER', 'root');
$pass = (string) Env::get('DB_PASS', '');

// The database may still be starting when the app boots, so retry for ~60 s.
$db = null;
for ($attempt = 1; $attempt <= 20; $attempt++) {
    $db = @mysqli_connect($host, $user, $pass, $name, $port);
    if ($db !== false) {
        break;
    }
    fwrite(STDERR, "[setup] Database not reachable yet ($attempt/20): " . mysqli_connect_error() . "\n");
    sleep(3);
}
if (!$db) {
    fwrite(STDERR, "[setup] Giving up: could not connect to $host:$port/$name. Check the DB_* variables.\n");
    exit(1);
}
$db->set_charset('utf8mb4');

$exists = $db->query("SHOW TABLES LIKE 'researchers'");
if ($exists && $exists->num_rows > 0) {
    echo "[setup] Tables already exist in `$name`, nothing to do.\n";
    exit(0);
}

$strip = static fn (string $sql): string => (string) preg_replace(
    '/^\s*(DROP DATABASE|CREATE DATABASE|USE)\b[^;]*;\s*$/mi',
    '',
    $sql
);

foreach (['schema.sql', 'seed.sql'] as $file) {
    $sql = $strip((string) file_get_contents(__DIR__ . "/$file"));

    if (!$db->multi_query($sql)) {
        fwrite(STDERR, "[setup] Error in $file: {$db->error}\n");
        exit(1);
    }
    // Step through every statement so errors in later ones are reported too.
    do {
        if ($result = $db->store_result()) {
            $result->free();
        }
        if ($db->errno) {
            fwrite(STDERR, "[setup] Error in $file: {$db->error}\n");
            exit(1);
        }
    } while ($db->more_results() && $db->next_result());

    if ($db->errno) {
        fwrite(STDERR, "[setup] Error in $file: {$db->error}\n");
        exit(1);
    }
    echo "[setup] Ran $file\n";
}

echo "[setup] Database `$name` is ready.\n";
