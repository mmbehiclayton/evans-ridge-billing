<?php
/**
 * Seed all Evans Ridge units from the site plan.
 * Run once from the project root:  php seed_units.php
 * Safe to re-run — uses INSERT OR IGNORE (skips units that already exist).
 */
declare(strict_types=1);

define('ROOT', __DIR__);
date_default_timezone_set('Africa/Nairobi');

$file = getenv('APP_CONFIG') ?: ROOT . '/config.php';
if (!is_file($file)) {
    exit("Missing config.php. Copy config.setup.php to config.php and edit it.\n");
}
$cfg = require $file;

$pdo = new PDO('sqlite:' . $cfg['db_path'], null, null, [
    PDO::ATTR_ERRMODE           => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec('PRAGMA journal_mode = WAL');

// Add tag column if the database was created before this migration
$cols = $pdo->query('PRAGMA table_info(units)')->fetchAll(PDO::FETCH_COLUMN, 1);
if ($cols && !in_array('tag', $cols, true)) {
    $pdo->exec("ALTER TABLE units ADD COLUMN tag TEXT CHECK (tag IN ('not_available','show','club'))");
    echo "Migration: added tag column to units.\n";
}

// -----------------------------------------------------------------------
// All units from the Evans Ridge site plan (NO. 1556/501/1, Naivasha)
//
// Top row  (facing road from north): 1556/503 – 1556/514
// Bottom row (facing road from south): 1556/515 – 1556/526
//
// Columns: code, description, list_price_cents (null = set later), tag
// -----------------------------------------------------------------------
$units = [
    // Top row — left to right as viewed on the map (514 → 503)
    ['1556/514', '4-Bedroom Villa',  null,         null],
    ['1556/513', '4-Bedroom Villa',  null,         null],
    ['1556/512', '4-Bedroom Villa',  null,         null],
    ['1556/511', '4-Bedroom Villa',  null,         null],
    ['1556/510', '4-Bedroom Villa',  null,         null],
    ['1556/509', '4-Bedroom Villa',  null,         null],
    ['1556/508', '4-Bedroom Villa',  null,         null],
    ['1556/507', '4-Bedroom Villa',  null,         null],
    ['1556/506', '4-Bedroom Villa',  null,         null],
    ['1556/505', '4-Bedroom Villa',  null,         null],
    ['1556/504', '4-Bedroom Villa',  null,         null],
    ['1556/503', 'Show House',        null,         'show'],

    // Bottom row — left to right as viewed on the map (526 → 515)
    ['1556/526', '4-Bedroom Villa',  null,         null],
    ['1556/525', '4-Bedroom Villa',  null,         null],
    ['1556/524', '4-Bedroom Villa',  null,         null],
    ['1556/523', '4-Bedroom Villa',  null,         null],
    ['1556/522', '4-Bedroom Villa',  null,         null],
    ['1556/521', '4-Bedroom Villa',  null,         null],
    ['1556/520', '4-Bedroom Villa',  null,         null],
    ['1556/519', '4-Bedroom Villa',  null,         null],
    ['1556/518', '4-Bedroom Villa',  null,         null],
    ['1556/517', '4-Bedroom Villa',  null,         null],
    ['1556/516', 'Club House',        null,         'club'],
    ['1556/515', '4-Bedroom Villa',  null,         null],
];

$stmt = $pdo->prepare(
    'INSERT OR IGNORE INTO units (code, description, list_price_cents, tag) VALUES (?,?,?,?)'
);

$inserted = 0;
$skipped  = 0;
foreach ($units as [$code, $desc, $price, $tag]) {
    $stmt->execute([$code, $desc, $price, $tag]);
    if ($stmt->rowCount() > 0) {
        echo "  Added : $code ($desc)" . ($tag ? " [$tag]" : '') . "\n";
        $inserted++;
    } else {
        echo "  Exists: $code — skipped\n";
        $skipped++;
    }
}

echo "\nDone. $inserted unit(s) added, $skipped already existed.\n";
