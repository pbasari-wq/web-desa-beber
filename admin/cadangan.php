<?php
// Cadangan database (khusus admin): buat manual, unduh, hapus.
require dirname(__DIR__) . '/includes/init.php';
require ROOT . '/includes/cadangan.php';
wajib_admin();

$menu_admin = 'cadangan';
$judul_admin = 'Cadangan Data';

if (isset($_GET['unduh'])) {
    $jalur = berkas_cadangan_sah((string)$_GET['unduh']);
    if (!$jalur) {
        http_response_code(404);
        exit('Berkas tidak ditemukan.');
    }
    header('Content-Type: application/gzip');
    header('Content-Disposition: attachment; filename="' . basename($jalur) . '"');
    header('Content-Length: ' . filesize($jalur));
    readfile($jalur);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['perintah'] ?? '') === 'hapus') {
        if ($jalur = berkas_cadangan_sah((string)($_POST['nama'] ?? ''))) {
            unlink($jalur);
            flash('sukses', 'Berkas cadangan dihapus.');
        }
    } else {
        try {
            flash('sukses', 'Cadangan dibuat: ' . buat_cadangan());
        } catch (Throwable $ex) {
            flash('galat', 'Gagal membuat cadangan: ' . $ex->getMessage());
        }
    }
    alihkan('admin/cadangan.php');
}

$berkas = daftar_cadangan();
require __DIR__ . '/_atas.php';
?>
<div class="admin-kartu mb-3" style="max-width:900px">
    <p class="mb-2">Cadangan berisi seluruh isi database (berita, profil, data potensi, akun). Dibuat <strong>otomatis setiap <?= CADANGAN_INTERVAL_HARI ?> hari</strong> saat admin membuka dasbor, atau terjadwal lewat cron server (lihat README). Sistem menyimpan <?= CADANGAN_SIMPAN ?> cadangan terbaru.</p>
    <p class="small text-muted mb-3">Foto di folder <code>uploads/</code> tidak termasuk; salin folder tersebut secara berkala lewat pengelola berkas hosting. Untuk memulihkan, impor berkas <code>.sql.gz</code> lewat phpMyAdmin.</p>
    <form method="post"><?= csrf_field() ?><button class="btn btn-sorgum"><i class="bi bi-database-down"></i> Buat cadangan sekarang</button></form>
</div>
<div class="admin-kartu table-responsive" style="max-width:900px">
    <table class="table align-middle mb-0">
        <thead><tr><th>Berkas</th><th>Waktu</th><th>Ukuran</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($berkas as $b): ?>
        <tr>
            <td><code><?= e($b['nama']) ?></code></td>
            <td class="small"><?= e(tanggal_indo(date('Y-m-d H:i:s', $b['waktu']))) ?> <?= e(date('H.i', $b['waktu'])) ?></td>
            <td class="small"><?= e(angka($b['ukuran'] / 1024, 1)) ?> KB</td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="?unduh=<?= urlencode($b['nama']) ?>"><i class="bi bi-download"></i> Unduh</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Hapus berkas cadangan ini?')">
                    <?= csrf_field() ?><input type="hidden" name="perintah" value="hapus"><input type="hidden" name="nama" value="<?= e($b['nama']) ?>">
                    <button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$berkas): ?><tr><td colspan="4" class="text-muted">Belum ada cadangan.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/_bawah.php'; ?>
