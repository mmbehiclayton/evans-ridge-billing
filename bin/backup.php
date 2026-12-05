<?php
// Safe copy of the live database; keeps the newest 30. Run daily from cron.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/src/bootstrap.php';

umask(0077);
$dir = dirname(config()['db_path']) . '/backups';
if (!is_dir($dir)) mkdir($dir, 0700, true);
$target = $dir . '/app-' . date('Y-m-d-His') . '.sqlite';

backup_database($target);   // an exception here makes cron report the failure

$files = glob($dir . '/app-*.sqlite');
rsort($files);
foreach (array_slice($files, 30) as $old) unlink($old);
echo "Backup written: $target\n";
