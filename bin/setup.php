<?php
// Creates the database and the admin login. Run again to reset the password.
// Usage: php bin/setup.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/src/bootstrap.php';

function ask(string $label, bool $hidden = false): string
{
    echo $label . ': ';
    $tty = $hidden && function_exists('shell_exec') && stream_isatty(STDIN);
    if ($tty) shell_exec('stty -echo');
    $v = trim((string) fgets(STDIN));
    if ($tty) { shell_exec('stty echo'); echo "\n"; }
    return $v;
}

umask(0077);
db()->exec(file_get_contents(ROOT . '/schema.sql'));

$name = ask('Admin name');
$email = ask('Admin email');
$password = ask('Password (min 10 characters)', true);
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) {
    fwrite(STDERR, "\nNeed a name, a valid email and a password of 10+ characters.\n");
    exit(1);
}
// Single admin: an existing account is replaced
$existing = row('SELECT id FROM users LIMIT 1');
$hash = password_hash($password, PASSWORD_DEFAULT);
if ($existing) {
    q('UPDATE users SET name = ?, email = ?, password_hash = ? WHERE id = ?', [$name, $email, $hash, $existing['id']]);
} else {
    q('INSERT INTO users (name, email, password_hash) VALUES (?,?,?)', [$name, $email, $hash]);
}
q('DELETE FROM login_attempts');
echo "\nAdmin account saved. Database: " . config()['db_path'] . "\n";
