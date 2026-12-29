<?php

// Pas kësaj kohe kërkohet hyrje e re, edhe nëse faqja përdoret pa pushim.
const SESSION_MAX_SECONDS = 12 * 60 * 60;

function is_https(): bool
{
    // Në Wasmer HTTPS-in e mbyll serveri para PHP-së.
    return is_hosted()
        || (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443'
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function is_local_host(): bool
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $hostname = preg_replace('/:\d+$/', '', $host);

    $pattern = '/^(localhost|127\.0\.0\.1|\[::1\]|192\.168\.\d+\.\d+|10\.\d+\.\d+\.\d+'
        . '|172\.(1[6-9]|2\d|3[01])\.\d+\.\d+|[a-z0-9-]+\.test|[a-z0-9.-]+\.local)$/D';

    return (bool) preg_match($pattern, $hostname);
}

function security_headers(): void
{
    // Shfletuesi ngarkon vetëm skedarët e kësaj faqeje: asnjë skript, stil ose kornizë nga jashtë.
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; "
        . "img-src 'self' data:; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-origin');
    if (is_hosted()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

// "__Host-" e ndalon një faqe tjetër të të njëjtit hosting ta vendosë ose ta zëvendësojë këtë cookie.
function session_cookie_name(): string
{
    return is_hosted() ? '__Host-rrb_session' : 'rrb_session';
}

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    security_headers();

    // Në server të vërtetë faqja hapet vetëm me HTTPS; në kompjuterin lokal lejohet HTTP.
    if (!is_https() && !is_local_host()) {
        header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
        exit;
    }

    if (is_hosted()) {
        session_set_save_handler(new DbSessionStore(), true);
    }

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name(session_cookie_name());
    session_start();
}

// Shenjë e fjalëkalimit në sesion: kur ndërrohet fjalëkalimi, hyrjet në pajisjet tjera mbyllen vetë.
function password_mark(string $hash): string
{
    return hash('sha256', $hash);
}

// Përdoruesi i kyçur lexohet nga databaza në çdo kërkesë, që ndryshimi i rolit, i fjalëkalimit
// ose i linkut të adminit dhe fshirja e llogarisë të vlejnë menjëherë.
function current_user(): ?array
{
    static $loaded = false;
    static $user = null;

    if (!$loaded) {
        $loaded = true;
        $id = (int) ($_SESSION['user_id'] ?? 0);
        if ($id > 0) {
            $row = db_one('SELECT id, name, email, role, password, created_at FROM users WHERE id = ?', [$id]);
            $valid = $row !== null
                && hash_equals(password_mark($row['password']), (string) ($_SESSION['password_mark'] ?? ''))
                && time() - (int) ($_SESSION['login_at'] ?? 0) < SESSION_MAX_SECONDS
                && ($row['role'] !== 'admin' || admin_confirmed());
            if ($valid) {
                unset($row['password']);
                $user = $row;
            } else {
                unset($_SESSION['user_id'], $_SESSION['password_mark'], $_SESSION['login_at'], $_SESSION['admin_secret']);
            }
        }
    }

    return $user;
}

function is_admin(): bool
{
    $user = current_user();

    return $user !== null && $user['role'] === 'admin';
}

function log_in(int $id): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf_token'], $_SESSION['admin_secret']);
    $_SESSION['user_id'] = $id;
    $_SESSION['login_at'] = time();
    $_SESSION['password_mark'] = password_mark((string) db_value('SELECT password FROM users WHERE id = ?', [$id]));
}

function log_out(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $cookie['path'],
        'domain'   => $cookie['domain'],
        'secure'   => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'],
    ]);
    session_destroy();
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('Hyr në llogari për të vazhduar.', 'error');
        redirect(url('login.php?next=' . rawurlencode(current_path())));
    }

    return $user;
}

function require_admin(): array
{
    // Në hosting admini hyn me linkun e vet, jo nga faqja e zakonshme e hyrjes.
    if (is_hosted() && current_user() === null) {
        redirect(url('admin_login.php'));
    }
    $user = require_login();
    if ($user['role'] !== 'admin') {
        abort(403, 'Kjo faqe është vetëm për administratorët.');
    }

    return $user;
}

// Pas hyrjes lejohet kthimi vetëm te një faqe e këtij projekti.
function safe_next(string $next): string
{
    return preg_match('#^(admin/)?[a-z_]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$#D', $next) ? $next : '';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    // Kur skedari kalon post_max_size, PHP e zbraz $_POST plotësisht.
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        abort(413, 'Skedari që zgjodhe është shumë i madh për serverin. Zgjidh një foto deri në 5 MB.');
    }

    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(403, 'Kërkesa u refuzua: token-i CSRF mungon ose ka skaduar. Kthehu, rifresko faqen dhe provo përsëri.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}
