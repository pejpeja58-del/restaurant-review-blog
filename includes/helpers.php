<?php

ini_set('default_charset', 'UTF-8');
ini_set('display_errors', '0');
// Regjistri i gabimeve të mos përmbajë vlerat e funksioneve, p.sh. një fjalëkalim.
ini_set('zend.exception_ignore_args', '1');
header_remove('X-Powered-By');

define('APP_ROOT', dirname(__DIR__));

set_exception_handler(function (Throwable $error): void {
    // Tabelat mungojnë ende: dërgo te instalimi i parë.
    if ($error instanceof PDOException && $error->getCode() === '42S02'
        && !headers_sent() && script_path() !== 'install.php') {
        redirect(url('install.php'));
    }

    error_log((string) $error);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo is_hosted()
        ? 'Ndodhi një gabim në server. Provo përsëri pas pak.'
        : 'Ndodhi një gabim në server. Nëse sapo e instalove projektin, kontrollo config.php dhe a është importuar database.sql.';
});

// Escaping për çdo tekst që shfaqet në HTML.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Rruga e skriptit aktual brenda projektit, p.sh. "admin/index.php".
function script_path(): string
{
    static $path = null;

    if ($path === null) {
        $root = str_replace('\\', '/', (string) realpath(APP_ROOT));
        $script = str_replace('\\', '/', (string) realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
        $path = ($root !== '' && str_starts_with($script, $root . '/'))
            ? substr($script, strlen($root) + 1)
            : basename($script);
    }

    return $path;
}

// Lidhje relative drejt një faqeje të projektit, nga cilado dosje.
function url(string $path): string
{
    return str_repeat('../', substr_count(script_path(), '/')) . $path;
}

// Stilet dhe skriptet marrin një shenjë nga përmbajtja e tyre, që pas një përditësimi
// shfletuesi të mos përdorë versionin e vjetër.
function asset(string $path): string
{
    return url($path) . '?v=' . substr((string) md5_file(APP_ROOT . '/' . $path), 0, 8);
}

function current_path(): string
{
    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');

    return script_path() . ($query !== '' ? '?' . $query : '');
}

function clean_text(string $value): string
{
    return (string) preg_replace('/^[\s\p{Z}\p{C}]+|[\s\p{Z}\p{C}]+$/u', '', $value);
}

function post_text(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? clean_text($value) : '';
}

function query_text(string $key): string
{
    $value = $_GET[$key] ?? '';

    return is_string($value) ? clean_text($value) : '';
}

function to_id($value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return $id === false ? 0 : $id;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function format_date(?string $value): string
{
    $time = $value ? strtotime($value) : false;

    return $time ? date('d.m.Y', $time) : '';
}

// Koha e saktë në orën e Kosovës, nga sekondat që ruhen në databazë.
function format_time(int $seconds): string
{
    try {
        return (new DateTimeImmutable('@' . $seconds))
            ->setTimezone(new DateTimeZone('Europe/Belgrade'))
            ->format('d.m.Y, H:i');
    } catch (Exception $error) {
        return gmdate('d.m.Y, H:i', $seconds) . ' UTC';
    }
}

function format_rating($value): string
{
    return number_format((float) $value, 1, ',', '');
}

function count_label(int $count, string $one, string $many): string
{
    return $count . ' ' . ($count === 1 ? $one : $many);
}

function excerpt(string $text, int $length = 150): string
{
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    if (mb_strlen($text) <= $length) {
        return $text;
    }

    return rtrim(mb_substr($text, 0, $length - 1)) . '…';
}

// Teksti me rreshta bosh ndahet në paragrafë HTML, gjithmonë i escape-uar.
function paragraphs(string $text): string
{
    $html = '';
    foreach (preg_split('/\R\s*\R/u', trim($text)) ?: [] as $block) {
        $block = trim($block);
        if ($block !== '') {
            $html .= '<p>' . nl2br(e($block), false) . "</p>\n";
        }
    }

    return $html;
}
