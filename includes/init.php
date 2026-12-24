<?php
// Titik masuk bersama: dimuat di awal setiap halaman.

declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('VERSI_APLIKASI', '1.0.0');

$berkas_config = ROOT . '/config.php';
if (!is_file($berkas_config)) {
    http_response_code(500);
    exit('config.php belum ada. Salin config.example.php menjadi config.php lalu isi kredensial database.');
}
$CONFIG = require $berkas_config;

if (!empty($CONFIG['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

date_default_timezone_set('Asia/Jakarta');

if (PHP_SAPI !== 'cli') {
    // Header keamanan dasar
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_name('desa_sesi');
    session_start();
}

require ROOT . '/includes/db.php';
require ROOT . '/includes/helpers.php';
require ROOT . '/includes/gambar.php';
require ROOT . '/includes/auth.php';
