<?php
// Cadangan database terjadwal.
//
// Cara 1 (disarankan) — cron di cPanel/server, mis. setiap Minggu pukul 02.00:
//   0 2 * * 0  php /home/USER/public_html/cron/cadangan.php
//
// Cara 2 — layanan cron berbasis URL (jika hosting tidak menyediakan cron CLI):
//   https://namadesa.desa.id/cron/cadangan.php?token=ISI_cron_token_DI_config.php
//   (token minimal 24 karakter; kosongkan cron_token untuk menonaktifkan akses lewat URL)

require dirname(__DIR__) . '/includes/init.php';
require ROOT . '/includes/cadangan.php';

if (PHP_SAPI !== 'cli') {
    $token = (string)($CONFIG['cron_token'] ?? '');
    if (strlen($token) < 24 || !hash_equals($token, (string)($_GET['token'] ?? ''))) {
        http_response_code(403);
        exit('Ditolak.');
    }
    header('Content-Type: text/plain; charset=utf-8');
}

try {
    echo 'OK ' . buat_cadangan() . PHP_EOL;
} catch (Throwable $e) {
    http_response_code(500);
    echo 'GAGAL ' . $e->getMessage() . PHP_EOL;
    exit(1);
}
