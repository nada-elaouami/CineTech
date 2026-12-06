<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

// Pin every PHPUnit process to its dedicated SQLite database, regardless of
// DATABASE_URL inherited from the shell or another environment.
$testDatabaseUrl = 'sqlite:///'.dirname(__DIR__).'/var/cinetech_test.db';
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'test';
$_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = $testDatabaseUrl;
putenv('APP_ENV=test');
putenv('DATABASE_URL='.$testDatabaseUrl);

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}
