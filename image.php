<?php
// Shfaq fotot e ruajtura në MySQL (vetëm në hosting). Nuk hap sesion.
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/uploads.php';

$name = $_GET['f'] ?? '';
$data = is_image_name($name) ? db_value('SELECT data FROM images WHERE name = ?', [$name]) : false;

if ($data === false) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . (str_ends_with($name, '.png') ? 'image/png' : 'image/jpeg'));
header('Content-Length: ' . strlen($data));
header('Cache-Control: public, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'");
echo $data;
