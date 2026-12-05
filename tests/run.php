<?php
// Checks the money and receipt rules against a temporary database.
declare(strict_types=1);

$tmp = tempnam(sys_get_temp_dir(), 'er');
$cfg = $tmp . '.php';
$base = require dirname(__DIR__) . '/config.example.php';
$base['db_path'] = $tmp;
file_put_contents($cfg, '<?php return ' . var_export($base, true) . ';');
putenv("APP_CONFIG=$cfg");
require dirname(__DIR__) . '/src/bootstrap.php';

$failed = 0;
function check(string $name, bool $ok): void
{
    global $failed;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . "\n";
    if (!$ok) $failed++;
}
function throws(callable $fn): bool
{
    try { $fn(); } catch (UserError | PDOException) { return true; }
    return false;
}

db()->exec(file_get_contents(ROOT . '/schema.sql'));
q("INSERT INTO clients (full_name, phone, created_at) VALUES ('Jane Wanjiku','0700000000','2026-01-01')");
q("INSERT INTO units (code, description) VALUES ('V1','Villa')");
q("INSERT INTO sales (client_id, unit_id, agreed_price_cents, agreement_date) VALUES (1,1,100000000,'2026-01-01')");
$today = date('Y-m-d');
$pay = fn(string $amt, string $ref, string $m = 'mpesa') => Receipts::issue(1, $amt, $m, $ref, $today, 'Admin');
$get = fn(int $id) => row('SELECT * FROM payments WHERE id = ?', [$id]);

check('money parsing', parse_money('1,500,000.5') === 150000050);
check('bad amounts rejected', throws(fn() => parse_money('-5')) && throws(fn() => parse_money('1.234')) && throws(fn() => parse_money('0')));
check('money formatting', money(150000005) === 'KES 1,500,000.05');
check('amount in words', amount_in_words(125000050) === 'Kenya shillings one million two hundred and fifty thousand and fifty cents only');

$a = $pay('400,000', 'abc123');
check('first receipt number', $get($a)['receipt_no'] === 'ER-' . date('Y') . '-000001');
check('balance after first', (int) $get($a)['balance_after_cents'] === 60000000);
check('duplicate reference rejected', throws(fn() => $pay('1000', 'ABC123')));
check('overpayment rejected', throws(fn() => $pay('600000.01', 'X1')));
check('reference required for M-Pesa', throws(fn() => $pay('1000', '')));
check('future date rejected', throws(fn() => Receipts::issue(1, '1', 'cash', '', '2999-01-01', 'Admin')));
$b = $pay('100000', '', 'cash');
check('failed attempts use no numbers', str_ends_with($get($b)['receipt_no'], '000002'));

check('delete blocked', throws(fn() => q('DELETE FROM payments WHERE id = ?', [$a])));
check('edit blocked', throws(fn() => q('UPDATE payments SET amount_cents = 1 WHERE id = ?', [$a])));
check('void needs a reason', throws(fn() => Receipts::void($a, 'x')));
Receipts::void($a, 'Bounced transfer');
check('void restores balance', Receipts::paid(1) === 10000000);
check('cannot void twice', throws(fn() => Receipts::void($a, 'Again please')));
check('cannot un-void', throws(fn() => q('UPDATE payments SET voided_at = NULL WHERE id = ?', [$a])));
check('reference reusable after void', $pay('400000', 'ABC123') > 0);
$pay('500000', 'FINAL');
check('paid in full', Receipts::paid(1) === 100000000);
check('nothing more accepted', throws(fn() => $pay('1', 'MORE')));
check('PDF renders', str_starts_with(receipt_pdf($get($b)), '%PDF'));

check('percent paid rounds down', percent_paid(999, 1000) === 99 && percent_paid(1000, 1000) === 100);

// An older database gains the new column and keeps its rows
q('ALTER TABLE units DROP COLUMN list_price_cents');
db(true);
check('migration keeps data', row('SELECT code, list_price_cents FROM units WHERE id = 1') === ['code' => 'V1', 'list_price_cents' => null]);

db(true);               // Windows cannot delete a database that is still open
gc_collect_cycles();
array_map('unlink', glob($tmp . '*'));
echo $failed ? "$failed failed\n" : "All passed\n";
exit($failed ? 1 : 0);
