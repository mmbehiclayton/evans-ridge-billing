<?php
declare(strict_types=1);

/** A problem the admin can fix; the message is safe to show. */
class UserError extends RuntimeException {}

const METHODS = ['mpesa' => 'M-Pesa', 'bank' => 'Bank transfer', 'cheque' => 'Cheque', 'cash' => 'Cash'];

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function row(string $sql, array $params = []): ?array
{
    return q($sql, $params)->fetch() ?: null;
}

function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function money(int $cents): string
{
    return 'KES ' . number_format(intdiv($cents, 100)) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
}

/** "1,500,000.50" -> 150000050. No floats involved. */
function parse_money(string $input): int
{
    $s = str_replace([',', ' '], '', trim($input));
    if (!preg_match('/^(\d{1,12})(?:\.(\d{1,2}))?$/', $s, $m)) {
        throw new UserError('Enter a valid amount, for example 250000 or 250,000.50.');
    }
    $cents = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    if ($cents <= 0) {
        throw new UserError('The amount must be more than zero.');
    }
    return $cents;
}

/** Whole percent paid, rounded down so 100 only ever means fully paid. */
function percent_paid(int $paid, int $price): int
{
    return $price > 0 ? min(100, intdiv($paid * 100, $price)) : 0;
}

/** Changes whenever the password does, so older sessions stop working. */
function password_stamp(string $hash): string
{
    return hash('sha256', $hash);
}

/** Re-check the signed-in admin's password before a sensitive action, with the login rate limit. */
function confirm_password(string $password): array
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    q('DELETE FROM login_attempts WHERE at < ?', [time() - 900]);
    if ((int) q('SELECT COUNT(*) FROM login_attempts WHERE ip = ?', [$ip])->fetchColumn() >= 5) {
        throw new UserError('Too many wrong passwords. Try again in 15 minutes.');
    }
    $user = row('SELECT * FROM users WHERE id = ?', [$_SESSION['user']['id']]);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        q('INSERT INTO login_attempts (ip, at) VALUES (?,?)', [$ip, time()]);
        throw new UserError('Your current password is not correct.');
    }
    return $user;
}

/** A consistent copy of the live database, safe to take while the app is in use. */
function backup_database(string $target): void
{
    $source = new SQLite3(config()['db_path'], SQLITE3_OPEN_READONLY);
    $copy = new SQLite3($target);
    $ok = $source->backup($copy);
    $copy->close();
    $source->close();
    if (!$ok) {
        throw new RuntimeException('Backup failed');
    }
}

/** "2026-12-05" or a timestamp -> "5 Dec 2026" */
function nice_date(?string $d): string
{
    return $d ? date('j M Y', strtotime($d)) : '';
}

/** What the admin typed before a form was rejected, so nothing has to be retyped. */
function old(string $key, ?string $default = ''): string
{
    return (string) ($GLOBALS['old_input'][$key] ?? $default ?? '');
}

/** Asset URL that changes when the file does, so browsers never show a stale style. */
function asset(string $file): string
{
    return "/assets/$file?v=" . filemtime(ROOT . "/public/assets/$file");
}

/** Kenyan numbers in any common form -> 2547XXXXXXXX, or '' if unusable. */
function wa_number(string $phone): string
{
    $n = preg_replace('/\D/', '', $phone);
    if (preg_match('/^0([17]\d{8})$/', $n, $m) || preg_match('/^([17]\d{8})$/', $n, $m)) return '254' . $m[1];
    return strlen($n) >= 11 && strlen($n) <= 15 ? $n : '';
}

/** Small line icons drawn for this app. */
function icon(string $name): string
{
    $paths = [
        'home' => '<path d="M3 11l9-7 9 7"/><path d="M6 10v10h12V10"/>',
        'pay' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
        'clients' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-5 15-5 16 0"/>',
        'units' => '<path d="M4 21V9l8-6 8 6v12"/><path d="M10 21v-6h4v6"/>',
        'balances' => '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>',
        'audit'     => '<path d="M9 12h6M9 16h4M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M9 8h6"/>',
        'occupancy' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $paths[$name] . '</svg>';
}

/** Progress bar in which each installment is its own segment. */
function payment_bar(array $amounts, int $price): string
{
    $paid = array_sum($amounts);
    $x = 0.0;
    $rects = '';
    foreach ($amounts as $a) {
        $w = $price > 0 ? $a / $price * 1000 : 0;
        $rects .= sprintf('<rect x="%.2f" width="%.2f" height="12"/>', $x, max($w - (count($amounts) > 1 ? 3 : 0), 2));
        $x += $w;
    }
    return '<svg class="bar" viewBox="0 0 1000 12" preserveAspectRatio="none" role="img" aria-label="'
        . percent_paid($paid, $price) . '% paid in ' . count($amounts) . ' installments">' . $rects . '</svg>';
}

/** CSS class hint for an audit action string. */
function audit_class(string $action): string
{
    if (str_contains($action, 'void') || str_contains($action, 'cancel')) return 'audit-bad';
    if (str_contains($action, 'login') || str_contains($action, 'password') || str_contains($action, 'backup')) return 'audit-warn';
    return 'audit-ok';
}

/** Path to the logo file, or '' when there is none. */
function logo_path(): string
{
    foreach ([config()['company']['logo'] ?? '', ROOT . '/public/assets/logo.png', ROOT . '/public/assets/Evans-Ridge-Real-Estate-Logo.png'] as $file) {
        if ($file !== '' && is_file($file)) return $file;
    }
    return '';
}

/** A brand colour from config.php, ignored if it is not a hex value. */
function brand(string $key, string $default): string
{
    $v = config()['company'][$key] ?? '';
    return preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? $v : $default;
}

/** Cents as a plain number for pre-filling an input. */
function plain_amount(?int $cents): string
{
    return $cents ? substr(money($cents), 4) : '';
}

function valid_date(string $d): string
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $d);
    if (!$dt || $dt->format('Y-m-d') !== $d) {
        throw new UserError('Enter a valid date.');
    }
    if ($d > date('Y-m-d')) {
        throw new UserError('The date cannot be in the future.');
    }
    return $d;
}

function number_words(int $n): string
{
    $ones = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven',
        'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
    $tens = [2 => 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
    if ($n === 0) return 'zero';
    if ($n < 20) return $ones[$n];
    if ($n < 100) return $tens[intdiv($n, 10)] . ($n % 10 ? '-' . $ones[$n % 10] : '');
    if ($n < 1000) return $ones[intdiv($n, 100)] . ' hundred' . ($n % 100 ? ' and ' . number_words($n % 100) : '');
    foreach ([1_000_000_000 => 'billion', 1_000_000 => 'million', 1000 => 'thousand'] as $size => $name) {
        if ($n >= $size) {
            $rest = $n % $size;
            return number_words(intdiv($n, $size)) . ' ' . $name . ($rest ? ($rest < 100 ? ' and ' : ' ') . number_words($rest) : '');
        }
    }
    return '';
}

function amount_in_words(int $cents): string
{
    $words = 'Kenya shillings ' . number_words(intdiv($cents, 100));
    if ($cents % 100) {
        $words .= ' and ' . number_words($cents % 100) . ' cents';
    }
    return $words . ' only';
}

function audit(string $action, string $details = ''): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    q('INSERT INTO audit_log (actor, ip, action, details, at) VALUES (?,?,?,?,?)',
        [$_SESSION['user']['email'] ?? null, $ip, $action, $details, date('Y-m-d H:i:s')]);
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function flash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'] = [$message, $type];
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function not_found(): never
{
    http_response_code(404);
    view('message', ['title' => 'Not found', 'message' => 'That page does not exist.']);
    exit;
}

function post(string $key, int $max = 200): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

function view(string $name, array $data = []): void
{
    extract($data);
    $GLOBALS['old_input'] = $_SESSION['old'] ?? [];
    unset($_SESSION['old']);
    ob_start();
    require ROOT . "/templates/$name.php";
    $content = ob_get_clean();
    require ROOT . '/templates/layout.php';
}
