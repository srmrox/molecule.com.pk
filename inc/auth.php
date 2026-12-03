<?php
// Login, session and CSRF helpers for the admin panel.
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

const MAX_ATTEMPTS = 5;        // failed logins allowed ...
const LOCK_SECONDS = 900;      // ... per 15 minutes, per IP address
const IDLE_TIMEOUT = 7200;     // log out after 2 hours without activity

function start_admin_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('molecule_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();

    // Basic hardening headers for every admin page.
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
}

function admin_account(): ?array
{
    return read_json(ADMIN_FILE);
}

function is_logged_in(): bool
{
    start_admin_session();
    if (empty($_SESSION['admin_user'])) {
        return false;
    }
    if (time() - ($_SESSION['last_seen'] ?? 0) > IDLE_TIMEOUT) {
        logout();
        return false;
    }
    $_SESSION['last_seen'] = time();
    return true;
}

function require_login(): void
{
    if (!admin_account()) {
        header('Location: setup.php');
        exit;
    }
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function logout(): void
{
    start_admin_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function csrf_token(): string
{
    start_admin_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    start_admin_session();
    $sent = (string) ($_POST['csrf'] ?? '');
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(400);
        exit('Your session expired. Go back, reload the page and try again.');
    }
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

/** Seconds left on a lockout for this IP, or 0. */
function login_locked_for(): int
{
    $all = read_json(THROTTLE_FILE) ?? [];
    $rec = $all[client_ip()] ?? null;
    if (!$rec) {
        return 0;
    }
    $age = time() - (int) $rec['first'];
    if ($age > LOCK_SECONDS) {
        return 0;
    }
    return ((int) $rec['count'] >= MAX_ATTEMPTS) ? LOCK_SECONDS - $age : 0;
}

function record_login_failure(): void
{
    $all = read_json(THROTTLE_FILE) ?? [];
    $now = time();
    // Drop old records so the file stays small.
    foreach ($all as $ip => $rec) {
        if ($now - (int) $rec['first'] > LOCK_SECONDS) {
            unset($all[$ip]);
        }
    }
    $ip = client_ip();
    $rec = $all[$ip] ?? ['first' => $now, 'count' => 0];
    $rec['count']++;
    $all[$ip] = $rec;
    write_json(THROTTLE_FILE, $all);
}

function clear_login_failures(): void
{
    $all = read_json(THROTTLE_FILE) ?? [];
    unset($all[client_ip()]);
    write_json(THROTTLE_FILE, $all);
}

function attempt_login(string $user, string $pass): bool
{
    $acct = admin_account();
    $ok = $acct
        && hash_equals(strtolower($acct['username']), strtolower($user))
        && password_verify($pass, $acct['password_hash']);
    if (!$ok) {
        // Burn similar time when the user is unknown.
        if (!$acct) {
            password_verify($pass, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        }
        record_login_failure();
        return false;
    }
    if (password_needs_rehash($acct['password_hash'], PASSWORD_DEFAULT)) {
        $acct['password_hash'] = password_hash($pass, PASSWORD_DEFAULT);
        write_json(ADMIN_FILE, $acct);
    }
    clear_login_failures();
    start_admin_session();
    session_regenerate_id(true);
    $_SESSION['admin_user'] = $acct['username'];
    $_SESSION['last_seen'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return true;
}

function set_admin_password(string $username, string $password): void
{
    write_json(ADMIN_FILE, [
        'username'      => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'updated'       => date('c'),
    ]);
}

function password_problem(string $pass, string $confirm): ?string
{
    if (strlen($pass) < 10) {
        return 'Use at least 10 characters.';
    }
    if ($pass !== $confirm) {
        return 'The two passwords are not the same.';
    }
    return null;
}

function flash(string $msg, string $type = 'ok'): void
{
    start_admin_session();
    $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type];
}

function take_flashes(): array
{
    start_admin_session();
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}
