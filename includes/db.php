<?php
// Koneksi database (PDO) — satu koneksi per permintaan.

function db(): PDO
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $CONFIG['db_host'], $CONFIG['db_nama']);
        try {
            $pdo = new PDO($dsn, $CONFIG['db_user'], $CONFIG['db_sandi'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit(!empty($CONFIG['debug']) ? 'Gagal terhubung ke database: ' . $e->getMessage() : 'Layanan sedang tidak tersedia.');
        }
    }
    return $pdo;
}

// Ambil satu baris
function db_satu(string $sql, array $param = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($param);
    $baris = $st->fetch();
    return $baris === false ? null : $baris;
}

// Ambil banyak baris
function db_semua(string $sql, array $param = []): array
{
    $st = db()->prepare($sql);
    $st->execute($param);
    return $st->fetchAll();
}

// Jalankan INSERT/UPDATE/DELETE, kembalikan jumlah baris terpengaruh
function db_jalan(string $sql, array $param = []): int
{
    $st = db()->prepare($sql);
    $st->execute($param);
    return $st->rowCount();
}

// Ambil satu nilai (kolom pertama baris pertama)
function db_nilai(string $sql, array $param = []): mixed
{
    $st = db()->prepare($sql);
    $st->execute($param);
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}
