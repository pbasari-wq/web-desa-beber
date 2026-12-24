<?php
// Salin file ini menjadi config.php lalu sesuaikan isinya.
// config.php TIDAK boleh di-commit ke Git (berisi sandi database).

return [
    'db_host' => 'localhost',
    'db_nama' => 'desa_beber',
    'db_user' => 'root',
    'db_sandi' => '',

    // URL dasar situs tanpa garis miring di akhir.
    // Lokal (Laragon/XAMPP): http://localhost/web-desa-beber
    // Produksi: https://namadesa.desa.id
    'base_url' => 'http://localhost/web-desa-beber',

    // true saat pengembangan (tampilkan error), false di server produksi.
    'debug' => true,

    // Token untuk cron/cadangan.php lewat URL (minimal 24 karakter acak). Kosongkan jika memakai cron CLI.
    'cron_token' => '',
];
