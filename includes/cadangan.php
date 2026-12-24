<?php
// Pencadangan database tanpa mysqldump (banyak hosting pemerintah menonaktifkan exec()).
// Hasil: backup/cadangan-YYYYmmdd-HHMMSS.sql.gz — dapat dipulihkan lewat phpMyAdmin (Impor).

const CADANGAN_SIMPAN = 10;      // jumlah berkas cadangan yang disimpan
const CADANGAN_INTERVAL_HARI = 7; // cadangan otomatis mingguan

function folder_cadangan(): string
{
    $f = ROOT . '/backup';
    if (!is_dir($f)) {
        mkdir($f, 0750, true);
    }
    return $f;
}

function buat_cadangan(): string
{
    @set_time_limit(300);
    $pdo = db();
    $nama = 'cadangan-' . date('Ymd-His') . '.sql.gz';
    $jalur = folder_cadangan() . '/' . $nama;
    $gz = gzopen($jalur, 'wb6');
    if (!$gz) {
        throw new RuntimeException('Folder backup/ tidak dapat ditulis.');
    }
    gzwrite($gz, "-- Cadangan database " . pengaturan('nama_desa', 'Desa') . "\n-- Dibuat: " . date('Y-m-d H:i:s') . "\n"
        . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tabel) {
        $buat = $pdo->query("SHOW CREATE TABLE `$tabel`")->fetch(PDO::FETCH_NUM)[1];
        gzwrite($gz, "DROP TABLE IF EXISTS `$tabel`;\n$buat;\n\n");
        $st = $pdo->query("SELECT * FROM `$tabel`", PDO::FETCH_NUM);
        $baris_buffer = [];
        while ($baris = $st->fetch()) {
            $nilai = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $baris);
            $baris_buffer[] = '(' . implode(',', $nilai) . ')';
            if (count($baris_buffer) >= 200) {
                gzwrite($gz, "INSERT INTO `$tabel` VALUES\n" . implode(",\n", $baris_buffer) . ";\n");
                $baris_buffer = [];
            }
        }
        if ($baris_buffer) {
            gzwrite($gz, "INSERT INTO `$tabel` VALUES\n" . implode(",\n", $baris_buffer) . ";\n");
        }
        gzwrite($gz, "\n");
    }
    gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
    gzclose($gz);

    simpan_pengaturan('cadangan_terakhir', date('Y-m-d H:i:s'));
    rotasi_cadangan();
    return $nama;
}

function daftar_cadangan(): array
{
    $berkas = glob(folder_cadangan() . '/cadangan-*.sql.gz') ?: [];
    rsort($berkas);
    return array_map(fn($f) => ['nama' => basename($f), 'ukuran' => filesize($f), 'waktu' => filemtime($f)], $berkas);
}

function rotasi_cadangan(): void
{
    foreach (array_slice(daftar_cadangan(), CADANGAN_SIMPAN) as $lama) {
        @unlink(folder_cadangan() . '/' . $lama['nama']);
    }
}

// Cadangan otomatis "tanpa cron": dipanggil saat admin membuka dasbor.
// Jika server menyediakan cron, pakai cron/cadangan.php (lihat README).
function cadangan_otomatis_bila_perlu(): ?string
{
    $terakhir = pengaturan('cadangan_terakhir');
    if ($terakhir !== '' && strtotime($terakhir) > time() - CADANGAN_INTERVAL_HARI * 86400) {
        return null;
    }
    try {
        return buat_cadangan();
    } catch (Throwable $e) {
        return null;
    }
}

// Nama berkas aman (mencegah ../)
function berkas_cadangan_sah(string $nama): ?string
{
    if (!preg_match('/^cadangan-\d{8}-\d{6}\.sql\.gz$/', $nama)) {
        return null;
    }
    $jalur = folder_cadangan() . '/' . $nama;
    return is_file($jalur) ? $jalur : null;
}
