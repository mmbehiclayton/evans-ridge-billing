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

/** Path to the logo file, or '' when there is none. */
function logo_path(): string
{
    foreach ([config()['company']['logo'] ?? '', ROOT . '/public/assets/logo.png'] as $file) {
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
    return $cents ? str_replace(['KES ', ','], '', money($cents)) : '';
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
    q('INSERT INTO audit_log (actor, action, details, at) VALUES (?,?,?,?)',
        [$_SESSION['user']['email'] ?? null, $action, $details, date('Y-m-d H:i:s')]);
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
    ob_start();
    require ROOT . "/templates/$name.php";
    $content = ob_get_clean();
    require ROOT . '/templates/layout.php';
}
