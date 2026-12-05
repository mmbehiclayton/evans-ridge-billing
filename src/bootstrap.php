<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
date_default_timezone_set('Africa/Nairobi');

require ROOT . '/vendor/autoload.php';
require ROOT . '/src/helpers.php';
require ROOT . '/src/Receipts.php';
require ROOT . '/src/documents.php';

function config(): array
{
    static $c = null;
    if ($c === null) {
        $file = getenv('APP_CONFIG') ?: ROOT . '/config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('Missing config.php. Copy config.example.php to config.php.');
        }
        $c = require $file;
    }
    return $c;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . config()['db_path'], null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA journal_mode = WAL');
    }
    return $pdo;
}
