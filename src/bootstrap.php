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

function db(bool $close = false): ?PDO
{
    static $pdo = null;
    if ($close) {
        return $pdo = null;
    }
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . config()['db_path'], null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA journal_mode = WAL');
        migrate($pdo);
    }
    return $pdo;
}

/** Brings an existing database up to date without touching its data. */
function migrate(PDO $pdo): void
{
    $columns = $pdo->query('PRAGMA table_info(units)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if ($columns && !in_array('list_price_cents', $columns, true)) {
        $pdo->exec('ALTER TABLE units ADD COLUMN list_price_cents INTEGER CHECK (list_price_cents > 0)');
    }
    if ($columns && !in_array('tag', $columns, true)) {
        $pdo->exec("ALTER TABLE units ADD COLUMN tag TEXT CHECK (tag IN ('not_available','show','club'))");
    }
    $auditCols = $pdo->query('PRAGMA table_info(audit_log)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if ($auditCols && !in_array('ip', $auditCols, true)) {
        $pdo->exec('ALTER TABLE audit_log ADD COLUMN ip TEXT');
    }
}
