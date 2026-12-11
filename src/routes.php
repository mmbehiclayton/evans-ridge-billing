<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; form-action 'self'");
header('Cache-Control: no-store');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
if (config()['force_https']) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

$method = $_SERVER['REQUEST_METHOD'];

// Public verification: no session, no login
if (preg_match('#^/verify/([a-f0-9]{32})$#', $path, $m)) {
    $p = row('SELECT * FROM payments WHERE verify_token = ?', [$m[1]]);
    if (!$p) not_found();
    view('verify', ['title' => 'Verify receipt', 'p' => $p]);
    exit;
}

session_name('er_session');
session_set_cookie_params(['httponly' => true, 'secure' => config()['force_https'], 'samesite' => 'Lax', 'path' => '/']);
ini_set('session.use_strict_mode', '1');
session_start();

if (isset($_SESSION['seen']) && time() - $_SESSION['seen'] > 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['seen'] = time();

if ($method === 'POST' && !hash_equals(csrf_token(), post('_csrf'))) {
    http_response_code(400);
    view('message', ['title' => 'This page expired', 'message' => 'Open the page again, then repeat the action. Nothing was saved.']);
    exit;
}

if ($path === '/login') {
    $error = null;
    if ($method === 'POST') {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        q('DELETE FROM login_attempts WHERE at < ?', [time() - 900]);
        if ((int) q('SELECT COUNT(*) FROM login_attempts WHERE ip = ?', [$ip])->fetchColumn() >= 5) {
            $error = 'Too many attempts. Try again in 15 minutes.';
        } else {
            $user = row('SELECT * FROM users WHERE email = ?', [post('email')]);
            if ($user && password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'])) {
                session_regenerate_id(true);
                unset($_SESSION['csrf']);
                $_SESSION['user'] = ['id' => $user['id'], 'name' => $user['name'], 'email' => $user['email'],
                    'stamp' => password_stamp($user['password_hash'])];
                q('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
                audit('login');
                redirect('/');
            }
            q('INSERT INTO login_attempts (ip, at) VALUES (?,?)', [$ip, time()]);
            $error = 'Wrong email or password.';
        }
    }
    view('login', ['title' => 'Sign in', 'error' => $error]);
    exit;
}

if (empty($_SESSION['user'])) redirect('/login');

// A password changed elsewhere (or reset with setup.php) signs this session out
$current = row('SELECT password_hash FROM users WHERE id = ?', [$_SESSION['user']['id']]);
if (!$current || !hash_equals(password_stamp($current['password_hash']), $_SESSION['user']['stamp'] ?? '')) {
    $_SESSION = [];
    session_regenerate_id(true);
    redirect('/login');
}

try {
    if ($path === '/logout' && $method === 'POST') {
        $_SESSION = [];
        session_destroy();
        redirect('/login');
    }

    if ($path === '/account') {
        view('account', ['title' => 'Account']);
        exit;
    }

    if ($path === '/account/password' && $method === 'POST') {
        // Passwords are read raw: trimming would change what the admin chose
        $user = confirm_password((string) ($_POST['current_password'] ?? ''));
        $new = (string) ($_POST['new_password'] ?? '');
        if (strlen($new) < 10) throw new UserError('The new password needs at least 10 characters.');
        if (strlen($new) > 72) throw new UserError('Use a password of 72 characters or fewer.');
        if ($new !== (string) ($_POST['confirm_password'] ?? '')) throw new UserError('The two new passwords do not match.');
        if (password_verify($new, $user['password_hash'])) throw new UserError('Choose a password different from the current one.');
        $hash = password_hash($new, PASSWORD_DEFAULT);
        q('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $user['id']]);
        session_regenerate_id(true);
        $_SESSION['user']['stamp'] = password_stamp($hash);
        audit('password.changed');
        flash('Password changed. Any other signed-in device has been signed out.');
        redirect('/account');
    }

    // POST with the password: the file holds every client's details
    if ($path === '/account/backup' && $method === 'POST') {
        confirm_password((string) ($_POST['current_password'] ?? ''));
        $file = tempnam(dirname(config()['db_path']), 'dl');
        try {
            backup_database($file);
            audit('backup.downloaded');
            header('Content-Type: application/vnd.sqlite3');
            header('Content-Disposition: attachment; filename="evans-ridge-backup-' . date('Y-m-d-Hi') . '.sqlite"');
            header('Content-Length: ' . filesize($file));
            readfile($file);
        } finally {
            @unlink($file);
        }
        exit;
    }

    $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    $like = '%' . $search . '%';

    if ($path === '/') {
        $sum = fn(string $from) => (int) q('SELECT COALESCE(SUM(amount_cents),0) FROM payments WHERE voided_at IS NULL AND paid_on >= ?', [$from])->fetchColumn();
        $allowed = ['units', 'clients', 'sales', 'payments'];
        $count = function(string $table) use ($allowed): int {
            if (!in_array($table, $allowed, true)) return 0;
            return (int) db()->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        };
        view('dashboard', [
            'title' => 'Dashboard',
            'today' => $sum(date('Y-m-d')),
            'month' => $sum(date('Y-m-01')),
            'year'  => $sum(date('Y-01-01')),
            'outstanding' => array_sum(array_map(fn($s) => $s['agreed_price_cents'] - $s['paid'], open_sales())),
            'free' => (int) q("SELECT COUNT(*) FROM units WHERE id NOT IN (SELECT unit_id FROM sales WHERE status = 'active')")->fetchColumn(),
            'receipts_month' => (int) q('SELECT COUNT(*) FROM payments WHERE voided_at IS NULL AND paid_on >= ?', [date('Y-m-01')])->fetchColumn(),
            'steps' => ['units' => $count('units'), 'clients' => $count('clients'), 'sales' => $count('sales'), 'payments' => $count('payments')],
            'recent' => rows('SELECT * FROM payments ORDER BY id DESC LIMIT 8'),
        ]);
        exit;
    }

    // Start a payment from anywhere: pick who is paying
    if ($path === '/payments/new') {
        view('pay_pick', ['title' => 'Record a payment', 'search' => $search, 'list' => open_sales($search)]);
        exit;
    }

    if ($path === '/receipts' || $path === '/receipts/export') {
        $status = in_array($_GET['status'] ?? '', ['valid', 'void'], true) ? $_GET['status'] : '';
        $month  = preg_match('/^\d{4}-\d{2}$/', $_GET['month'] ?? '') ? $_GET['month'] : '';
        $where  = '(receipt_no LIKE ? OR client_name LIKE ? OR reference LIKE ? OR unit_label LIKE ?)';
        $params = [$like, $like, $like, $like];
        if ($status !== '') $where .= $status === 'void' ? ' AND voided_at IS NOT NULL' : ' AND voided_at IS NULL';
        if ($month  !== '') { $where .= ' AND paid_on LIKE ?'; $params[] = $month . '%'; }
        $list = rows("SELECT * FROM payments WHERE $where ORDER BY id DESC LIMIT 2000", $params);
        if ($path === '/receipts/export') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="receipts-' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Receipt', 'Date', 'Client', 'Unit', 'Method', 'Reference', 'Amount (KES)', 'Status']);
            foreach ($list as $p) {
                fputcsv($out, [$p['receipt_no'], $p['paid_on'], $p['client_name'], $p['unit_label'],
                    METHODS[$p['method']], $p['reference'] ?? '', number_format($p['amount_cents'] / 100, 2),
                    $p['voided_at'] ? 'Void' : 'Valid']);
            }
            fclose($out);
            exit;
        }
        view('receipts', ['title' => 'Receipts', 'search' => $search, 'status' => $status, 'month' => $month,
            'list' => array_slice($list, 0, 200)]);
        exit;
    }

    if ($path === '/clients') {
        if ($method === 'POST') {
            $id = save_client(null);
            flash('Client added. Next, add the house they are buying.');
            redirect("/clients/$id");
        }
        view('clients', ['title' => 'Clients', 'search' => $search, 'clients' => rows(
            "SELECT c.*, COUNT(s.id) AS sales,
                    COALESCE(SUM(s.agreed_price_cents - (SELECT COALESCE(SUM(amount_cents),0) FROM payments p WHERE p.sale_id = s.id AND p.voided_at IS NULL)),0) AS balance
             FROM clients c LEFT JOIN sales s ON s.client_id = c.id AND s.status = 'active'
             WHERE c.full_name LIKE ? OR c.phone LIKE ?
             GROUP BY c.id ORDER BY c.full_name LIMIT 200", [$like, $like])]);
        exit;
    }

    if ($path === '/clients/new') {
        view('client_form', ['title' => 'Add client', 'client' => null]);
        exit;
    }

    if (preg_match('#^/clients/(\d+)/edit$#', $path, $m)) {
        $client = row('SELECT * FROM clients WHERE id = ?', [(int) $m[1]]) ?? not_found();
        view('client_form', ['title' => 'Edit client', 'client' => $client]);
        exit;
    }

    if (preg_match('#^/clients/(\d+)/delete$#', $path, $m) && $method === 'POST') {
        $client = row('SELECT * FROM clients WHERE id = ?', [(int) $m[1]]) ?? not_found();
        $saleCount = (int) q('SELECT COUNT(*) FROM sales WHERE client_id = ?', [$client['id']])->fetchColumn();
        if ($saleCount > 0) throw new UserError($client['full_name'] . ' has sale records and cannot be deleted. Cancel all their sales first.');
        q('DELETE FROM clients WHERE id = ?', [$client['id']]);
        audit('client.deleted', "client {$client['id']} {$client['full_name']}");
        flash($client['full_name'] . ' has been deleted.');
        redirect('/clients');
    }

    if (preg_match('#^/clients/(\d+)$#', $path, $m)) {
        $id = (int) $m[1];
        $client = row('SELECT * FROM clients WHERE id = ?', [$id]) ?? not_found();
        if ($method === 'POST') {
            save_client($id);
            flash('Client updated.');
            redirect($path);
        }
        $sales = rows('SELECT s.*, u.code, u.description FROM sales s JOIN units u ON u.id = s.unit_id WHERE client_id = ? ORDER BY s.id', [$id]);
        foreach ($sales as &$s) {
            $s['paid'] = Receipts::paid((int) $s['id']);
            $s['payments'] = rows('SELECT * FROM payments WHERE sale_id = ? ORDER BY paid_on, id', [$s['id']]);
        }
        unset($s);
        view('client', ['title' => $client['full_name'], 'client' => $client, 'sales' => $sales,
            'units' => rows("SELECT * FROM units WHERE id NOT IN (SELECT unit_id FROM sales WHERE status = 'active') ORDER BY code")]);
        exit;
    }

    if ($path === '/occupancy') {
        $units = rows("
            SELECT u.code, u.description, u.list_price_cents, u.tag,
                   s.id AS sale_id, s.client_id, s.agreed_price_cents,
                   c.full_name AS buyer,
                   COALESCE(paid.total,0) AS paid_cents,
                   CASE WHEN u.tag IN ('show','club','not_available') THEN u.tag
                        WHEN s.id IS NULL THEN 'available'
                        WHEN COALESCE(paid.total,0) > 0 THEN 'sold'
                        ELSE 'reserved' END AS occ_status
            FROM units u
            LEFT JOIN sales s ON s.unit_id = u.id AND s.status = 'active'
            LEFT JOIN clients c ON c.id = s.client_id
            LEFT JOIN (SELECT sale_id, SUM(amount_cents) AS total FROM payments
                       WHERE voided_at IS NULL GROUP BY sale_id) paid ON paid.sale_id = s.id
            ORDER BY u.code");
        view('occupancy', ['title' => 'Occupancy map', 'units' => $units]);
        exit;
    }

    if ($path === '/audit') {
        view('audit', ['title' => 'Audit log',
            'entries' => rows('SELECT * FROM audit_log ORDER BY id DESC LIMIT 500')]);
        exit;
    }

    if ($path === '/balances') {
        view('balances', ['title' => 'Balances', 'search' => $search, 'list' => open_sales($search)]);
        exit;
    }

    if (preg_match('#^/units/(\d+)/edit$#', $path, $m)) {
        $unit = row('SELECT * FROM units WHERE id = ?', [(int) $m[1]]) ?? not_found();
        if ($method === 'POST') {
            $code = post('code', 40);
            if ($code === '') throw new UserError('Enter the unit code.');
            if (row('SELECT 1 FROM units WHERE code = ? AND id != ?', [$code, $unit['id']])) throw new UserError('That unit code is already used by another unit.');
            $price = post('list_price') === '' ? null : parse_money(post('list_price'));
            q('UPDATE units SET code = ?, description = ?, list_price_cents = ? WHERE id = ?',
                [$code, post('description', 120), $price, $unit['id']]);
            audit('unit.updated', $unit['code'] . ($code !== $unit['code'] ? ' → ' . $code : ''));
            flash('Unit ' . $code . ' updated.');
            redirect('/units');
        }
        view('unit_form', ['title' => 'Edit unit', 'unit' => $unit]);
        exit;
    }

    if (preg_match('#^/units/(\d+)/delete$#', $path, $m) && $method === 'POST') {
        $unit = row('SELECT * FROM units WHERE id = ?', [(int) $m[1]]) ?? not_found();
        $saleCount = (int) q('SELECT COUNT(*) FROM sales WHERE unit_id = ?', [$unit['id']])->fetchColumn();
        if ($saleCount > 0) throw new UserError($unit['code'] . ' has sale records and cannot be deleted.');
        q('DELETE FROM units WHERE id = ?', [$unit['id']]);
        audit('unit.deleted', $unit['code']);
        flash($unit['code'] . ' deleted.');
        redirect('/units');
    }

    if (preg_match('#^/units/(\d+)/price$#', $path, $m) && $method === 'POST') {
        $unit = row('SELECT * FROM units WHERE id = ?', [(int) $m[1]]) ?? not_found();
        $price = post('list_price') === '' ? null : parse_money(post('list_price'));
        q('UPDATE units SET list_price_cents = ? WHERE id = ?', [$price, $unit['id']]);
        audit('unit.price', $unit['code'] . ' ' . ($price ? money($price) : 'cleared'));
        flash('List price saved for ' . $unit['code'] . '.');
        redirect('/units');
    }

    if (preg_match('#^/units/(\d+)/tag$#', $path, $m) && $method === 'POST') {
        $unit = row('SELECT * FROM units WHERE id = ?', [(int) $m[1]]) ?? not_found();
        $allowed = ['', 'not_available', 'show', 'club'];
        $tag = in_array(post('tag'), $allowed, true) ? post('tag') : '';
        q('UPDATE units SET tag = ? WHERE id = ?', [$tag !== '' ? $tag : null, $unit['id']]);
        audit('unit.tag', $unit['code'] . ' tag=' . ($tag ?: 'none'));
        flash('Label updated for ' . $unit['code'] . '.');
        redirect('/units');
    }

    if ($path === '/units') {
        if ($method === 'POST') {
            $code = post('code', 40);
            if ($code === '') throw new UserError('Enter the house or unit code.');
            if (row('SELECT 1 FROM units WHERE code = ?', [$code])) throw new UserError('That unit code already exists.');
            $price = post('list_price') === '' ? null : parse_money(post('list_price'));
            q('INSERT INTO units (code, description, list_price_cents) VALUES (?,?,?)', [$code, post('description', 120), $price]);
            audit('unit.added', $code);
            flash('Unit added.');
            $from = (int) post('client_id');   // came here from a client who needs a unit
            redirect($from ? "/clients/$from?sell=1" : '/units');
        }
        view('units', ['title' => 'Units', 'forClient' => (int) ($_GET['client'] ?? 0), 'units' => rows(
            "SELECT u.*, c.full_name AS buyer,
                    (SELECT COUNT(*) FROM sales WHERE unit_id = u.id) AS sale_count
             FROM units u
             LEFT JOIN sales s ON s.unit_id = u.id AND s.status = 'active'
             LEFT JOIN clients c ON c.id = s.client_id ORDER BY u.code")]);
        exit;
    }

    if ($path === '/sales' && $method === 'POST') {
        $clientId = (int) post('client_id');
        $unitId = (int) post('unit_id');
        row('SELECT 1 FROM clients WHERE id = ?', [$clientId]) ?? not_found();
        $unit = row('SELECT * FROM units WHERE id = ?', [$unitId]) ?? throw new UserError('Choose a unit.');
        if (row("SELECT 1 FROM sales WHERE unit_id = ? AND status = 'active'", [$unitId])) {
            throw new UserError('That unit is already on an active sale.');
        }
        q('INSERT INTO sales (client_id, unit_id, agreed_price_cents, agreement_date) VALUES (?,?,?,?)',
            // A blank price means the unit's list price
            [$clientId, $unitId,
             post('price') === '' && $unit['list_price_cents'] ? (int) $unit['list_price_cents'] : parse_money(post('price')),
             valid_date(post('agreement_date'))]);
        $saleId = (int) db()->lastInsertId();
        audit('sale.created', "sale $saleId");
        flash('Sale created. You can now record the first payment.');
        redirect("/clients/$clientId");
    }

    // Only for correcting mistakes: allowed while there are no valid payments
    if (preg_match('#^/sales/(\d+)/cancel$#', $path, $m) && $method === 'POST') {
        $sale = Receipts::sale((int) $m[1]) ?? not_found();
        if (Receipts::paid((int) $sale['id']) > 0) throw new UserError('This sale has payments. Void them first.');
        q("UPDATE sales SET status = 'cancelled' WHERE id = ?", [$sale['id']]);
        audit('sale.cancelled', "sale {$sale['id']}");
        flash('Sale cancelled.');
        redirect("/clients/{$sale['client_id']}");
    }

    if (preg_match('#^/sales/(\d+)/pay$#', $path, $m)) {
        $sale = Receipts::sale((int) $m[1]) ?? not_found();
        $form = ['amount' => post('amount'), 'method' => post('method'), 'reference' => post('reference', 60), 'paid_on' => post('paid_on') ?: date('Y-m-d')];
        $preview = null;
        $error = null;
        if ($method === 'POST') {
            try {
                if (post('step') === 'confirm') {
                    // One-time token stops a double click creating two receipts
                    $nonce = post('nonce');
                    if ($nonce === '' || !hash_equals($_SESSION['nonce'] ?? '', $nonce)) {
                        throw new UserError('This payment was already submitted. Check the dashboard before trying again.');
                    }
                    $id = Receipts::issue((int) $sale['id'], $form['amount'], $form['method'], $form['reference'], $form['paid_on'], $_SESSION['user']['name']);
                    unset($_SESSION['nonce']);
                    flash('Receipt created.');
                    redirect("/receipts/$id");
                }
                if (post('step') !== 'edit') {
                    $preview = Receipts::check((int) $sale['id'], $form['amount'], $form['method'], $form['reference'], $form['paid_on']);
                    $_SESSION['nonce'] = bin2hex(random_bytes(16));
                }
            } catch (UserError $ex) {
                $error = $ex->getMessage();
            }
        }
        view('pay', ['title' => 'Record payment', 'sale' => $sale, 'form' => $form, 'preview' => $preview, 'error' => $error,
            'balance' => (int) $sale['agreed_price_cents'] - Receipts::paid((int) $sale['id'])]);
        exit;
    }

    if (preg_match('#^\/receipts\/(\d+)\/delete$#', $path, $m) && $method === 'POST') {
        $p = row('SELECT * FROM payments WHERE id = ?', [(int) $m[1]]) ?? not_found();
        if (!$p['voided_at']) throw new UserError('Only voided receipts can be deleted.');
        q('DELETE FROM payments WHERE id = ?', [$p['id']]);
        audit('receipt.deleted', $p['receipt_no']);
        flash($p['receipt_no'] . ' deleted.');
        redirect('/receipts');
    }

    if (preg_match('#^/receipts/(\d+)(?:/(pdf|email|void|etims))?$#', $path, $m)) {
        $p = row('SELECT p.*, c.email AS client_email, c.phone AS client_phone, s.client_id FROM payments p
                  JOIN sales s ON s.id = p.sale_id JOIN clients c ON c.id = s.client_id WHERE p.id = ?', [(int) $m[1]]) ?? not_found();
        $action = $m[2] ?? '';
        if ($action === 'pdf') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $p['receipt_no'] . '.pdf"');
            echo receipt_pdf($p);
            exit;
        }
        if ($action !== '') {
            if ($method !== 'POST') redirect("/receipts/{$p['id']}");
            if ($action === 'email') {
                if ($p['voided_at']) throw new UserError('A voided receipt cannot be emailed.');
                email_receipt($p, (string) $p['client_email']);
                audit('receipt.emailed', $p['receipt_no']);
                flash('Receipt emailed to ' . $p['client_email'] . '.');
            } elseif ($action === 'void') {
                Receipts::void((int) $p['id'], post('reason'));
                flash('Receipt voided.');
            } else {
                if ($p['voided_at']) throw new UserError('An eTIMS number cannot be added to a voided receipt.');
                q('UPDATE payments SET etims_no = ? WHERE id = ?', [post('etims_no', 60) ?: null, $p['id']]);
                audit('receipt.etims', $p['receipt_no']);
                flash('eTIMS number saved.');
            }
            redirect("/receipts/{$p['id']}");
        }
        view('receipt', ['title' => $p['receipt_no'], 'p' => $p]);
        exit;
    }

    not_found();
} catch (UserError $ex) {
    flash($ex->getMessage(), 'error');
    if ($method === 'POST') $_SESSION['old'] = array_filter(array_diff_key($_POST, array_flip(['_csrf', 'password', 'current_password', 'new_password', 'confirm_password'])), 'is_string');
    if ($method !== 'POST') redirect('/');
    redirect(local_back($path));
} catch (Throwable $ex) {
    error_log((string) $ex);
    http_response_code(500);
    view('message', ['title' => 'Something went wrong', 'message' => 'The action was not completed. Check the error log.']);
}

/** Where to return after a rejected form (we send no Referer header). */
function local_back(string $path): string
{
    if (preg_match('#^/clients/(\d+)$#', $path, $c)) return "/clients/$c[1]/edit";
    if (preg_match('#^/(receipts|clients)/(\d+)#', $path, $m)) return "/$m[1]/$m[2]";
    if ($path === '/sales') return '/clients/' . (int) post('client_id');
    if (preg_match('#^/sales/(\d+)/cancel$#', $path, $m)) {
        return '/clients/' . (int) (Receipts::sale((int) $m[1])['client_id'] ?? 0);
    }
    if (preg_match('#^/units/(\d+)/edit$#', $path, $m)) return "/units/{$m[1]}/edit";
    if (str_starts_with($path, '/units/')) return '/units';
    if (str_starts_with($path, '/account')) return '/account';
    if ($path === '/clients' && $_SERVER['REQUEST_METHOD'] === 'POST') return '/clients/new';
    return in_array($path, ['/clients', '/units'], true) ? $path : '/';
}

function save_client(?int $id): int
{
    $name = post('full_name', 120);
    $phone = post('phone', 30);
    $email = post('email', 120);
    if ($name === '' || $phone === '') throw new UserError('Name and phone are required.');
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new UserError('Enter a valid email address.');
    $values = [$name, $phone, $email ?: null, post('id_or_pin', 30) ?: null];
    if ($id === null) {
        q('INSERT INTO clients (full_name, phone, email, id_or_pin, created_at) VALUES (?,?,?,?,?)', [...$values, date('Y-m-d H:i:s')]);
        $id = (int) db()->lastInsertId();
        audit('client.added', "client $id");
    } else {
        q('UPDATE clients SET full_name = ?, phone = ?, email = ?, id_or_pin = ? WHERE id = ?', [...$values, $id]);
        audit('client.updated', "client $id");
    }
    return $id;
}

/** Active sales that still have a balance, largest first. */
function open_sales(string $search = ''): array
{
    $like = '%' . $search . '%';
    return rows("SELECT s.id, s.client_id, s.agreed_price_cents, c.full_name, c.phone, u.code, u.description,
                    COALESCE(SUM(p.amount_cents), 0) AS paid, MAX(p.paid_on) AS last_paid
                 FROM sales s
                 JOIN clients c ON c.id = s.client_id
                 JOIN units u ON u.id = s.unit_id
                 LEFT JOIN payments p ON p.sale_id = s.id AND p.voided_at IS NULL
                 WHERE s.status = 'active' AND (c.full_name LIKE ? OR c.phone LIKE ? OR u.code LIKE ?)
                 GROUP BY s.id
                 HAVING paid < s.agreed_price_cents
                 ORDER BY s.agreed_price_cents - paid DESC", [$like, $like, $like]);
}
