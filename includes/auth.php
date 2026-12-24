<?php
// Autentikasi dan hak akses berjenjang.
//
// Peran:
//  - admin        : semua modul, pengaturan situs, pengguna, cadangan database
//  - editor       : semua modul konten dan berhak MENAYANGKAN (verifikator, mis. Sekretaris Desa)
//  - kontributor  : menulis berita/pengumuman dan mengunggah foto; tulisan masuk antrean verifikasi
//                   (sesuai alur di proposal: penulisan → verifikasi Sekdes → penayangan)

const PERAN = [
    'admin' => 'Admin',
    'editor' => 'Editor / Verifikator',
    'kontributor' => 'Kontributor',
];

const HAK_MODUL = [
    'admin' => ['*'],
    'editor' => ['berita', 'agenda', 'galeri', 'halaman', 'perangkat', 'layanan', 'potensi', 'data', 'produk', 'pesan'],
    'kontributor' => ['berita', 'galeri'],
];

const SESI_DIAM_MAKS = 7200; // keluar otomatis setelah 2 jam tidak aktif

function pengguna_aktif(): ?array
{
    $p = $_SESSION['pengguna'] ?? null;
    if ($p && (time() - ($_SESSION['aktif_terakhir'] ?? 0)) > SESI_DIAM_MAKS) {
        unset($_SESSION['pengguna']);
        return null;
    }
    if ($p) {
        $_SESSION['aktif_terakhir'] = time();
    }
    return $p;
}

function peran(): string
{
    return pengguna_aktif()['peran'] ?? '';
}

function boleh(string $modul): bool
{
    $hak = HAK_MODUL[peran()] ?? [];
    return in_array('*', $hak, true) || in_array($modul, $hak, true);
}

// Hanya admin & editor yang boleh menayangkan / memverifikasi
function boleh_terbitkan(): bool
{
    return in_array(peran(), ['admin', 'editor'], true);
}

function wajib_login(): void
{
    if (!pengguna_aktif()) {
        flash('info', 'Silakan masuk terlebih dahulu.');
        alihkan('admin/login.php');
    }
}

function wajib_modul(string $modul): void
{
    wajib_login();
    if (!boleh($modul)) {
        http_response_code(403);
        exit('Akun Anda tidak memiliki akses ke modul ini.');
    }
}

function wajib_admin(): void
{
    wajib_modul('*admin');
}

function ip_klien(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

// Coba login. Batas 8 percobaan gagal per 15 menit per alamat IP (dicatat di database).
function coba_login(string $username, string $sandi): bool
{
    $ip = ip_klien();
    db_jalan('DELETE FROM percobaan_login WHERE waktu < (NOW() - INTERVAL 1 DAY)');
    $gagal = (int)db_nilai('SELECT COUNT(*) FROM percobaan_login WHERE ip = ? AND waktu > (NOW() - INTERVAL 15 MINUTE)', [$ip]);
    if ($gagal >= 8) {
        throw new RuntimeException('Terlalu banyak percobaan gagal. Coba lagi 15 menit lagi.');
    }
    $p = db_satu('SELECT * FROM pengguna WHERE username = ?', [$username]);
    if ($p && password_verify($sandi, $p['sandi_hash'])) {
        if (!$p['aktif']) {
            throw new RuntimeException('Akun ini dinonaktifkan. Hubungi admin desa.');
        }
        if (password_needs_rehash($p['sandi_hash'], PASSWORD_DEFAULT)) {
            db_jalan('UPDATE pengguna SET sandi_hash = ? WHERE id = ?', [password_hash($sandi, PASSWORD_DEFAULT), $p['id']]);
        }
        session_regenerate_id(true);
        db_jalan('DELETE FROM percobaan_login WHERE ip = ?', [$ip]);
        db_jalan('UPDATE pengguna SET login_terakhir = NOW() WHERE id = ?', [$p['id']]);
        $_SESSION['pengguna'] = ['id' => (int)$p['id'], 'username' => $p['username'], 'nama' => $p['nama'], 'peran' => $p['peran']];
        $_SESSION['aktif_terakhir'] = time();
        return true;
    }
    db_jalan('INSERT INTO percobaan_login (ip) VALUES (?)', [$ip]);
    return false;
}

function keluar(): void
{
    $_SESSION = [];
    session_destroy();
}
