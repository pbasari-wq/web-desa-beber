<?php
require dirname(__DIR__) . '/includes/init.php';
wajib_modul('galeri');

$menu_admin = 'galeri';
$judul_admin = 'Galeri';
$saya = pengguna_aktif();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['perintah'] ?? '') === 'hapus') {
        $f = db_satu('SELECT * FROM galeri WHERE id = ?', [(int)$_POST['id']]);
        // Kontributor hanya boleh menghapus foto unggahannya sendiri
        if ($f && (boleh_terbitkan() || (int)$f['pengunggah_id'] === $saya['id'])) {
            db_jalan('DELETE FROM galeri WHERE id = ?', [$f['id']]);
            hapus_gambar($f['gambar']);
            flash('sukses', 'Foto dihapus.');
        }
    } else {
        $judul = trim((string)($_POST['judul'] ?? ''));
        $ket = mb_substr(trim((string)($_POST['keterangan'] ?? '')), 0, 300);
        $berkas = $_FILES['gambar'] ?? null;
        if ($judul === '' || mb_strlen($judul) > 150) {
            flash('galat', 'Judul foto wajib diisi (maks. 150 karakter).');
        } elseif (!$berkas || empty($berkas['name'][0])) {
            flash('galat', 'Pilih minimal satu foto.');
        } else {
            // Bisa unggah beberapa foto sekaligus dengan judul yang sama
            $jumlah = count($berkas['name']);
            $ok = 0;
            for ($i = 0; $i < min($jumlah, 20); $i++) {
                $satu = ['name' => $berkas['name'][$i], 'type' => $berkas['type'][$i], 'tmp_name' => $berkas['tmp_name'][$i], 'error' => $berkas['error'][$i], 'size' => $berkas['size'][$i]];
                try {
                    $jalur = simpan_gambar($satu, 'galeri');
                    db_jalan('INSERT INTO galeri (judul, keterangan, gambar, pengunggah_id) VALUES (?, ?, ?, ?)', [$judul, $ket, $jalur, $saya['id']]);
                    $ok++;
                } catch (RuntimeException $ex) {
                    flash('galat', $satu['name'] . ': ' . $ex->getMessage());
                }
            }
            if ($ok) {
                flash('sukses', $ok . ' foto ditambahkan.');
            }
        }
    }
    alihkan('admin/galeri.php');
}

$per = 24;
$total = (int)db_nilai('SELECT COUNT(*) FROM galeri');
$jumlah_hal = max(1, (int)ceil($total / $per));
$hal = min(max(1, (int)($_GET['hal'] ?? 1)), $jumlah_hal);
$offset = ($hal - 1) * $per;
$foto = db_semua("SELECT g.*, p.nama AS pengunggah FROM galeri g LEFT JOIN pengguna p ON p.id = g.pengunggah_id ORDER BY g.dibuat DESC LIMIT $per OFFSET $offset");
require __DIR__ . '/_atas.php';
?>
<form method="post" enctype="multipart/form-data" class="admin-kartu mb-4 row g-2 align-items-end">
    <?= csrf_field() ?>
    <div class="col-md-3"><label class="form-label" for="judul">Judul / kegiatan</label><input id="judul" name="judul" class="form-control" required maxlength="150"></div>
    <div class="col-md-4"><label class="form-label" for="ket">Keterangan</label><input id="ket" name="keterangan" class="form-control" maxlength="300"></div>
    <div class="col-md-3"><label class="form-label" for="gb">Foto (boleh lebih dari satu)</label><input id="gb" type="file" name="gambar[]" class="form-control" required multiple accept="image/jpeg,image/png,image/webp"></div>
    <div class="col-md-2"><button class="btn btn-sorgum w-100"><i class="bi bi-upload"></i> Unggah</button></div>
    <div class="col-12 form-text">Foto dari HP otomatis diperkecil agar situs tetap ringan. Maks. 20 foto sekali unggah.</div>
</form>
<div class="row g-3">
    <?php foreach ($foto as $f): ?>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="admin-kartu p-2 h-100">
            <img src="<?= e(url_gambar($f['gambar'])) ?>" class="img-fluid rounded" style="aspect-ratio:1;object-fit:cover;width:100%" alt="">
            <div class="d-flex justify-content-between align-items-start mt-2 gap-2">
                <div class="small"><strong><?= e($f['judul']) ?></strong><br><span class="text-muted"><?= e($f['keterangan']) ?></span>
                    <br><span class="text-muted"><?= e($f['pengunggah'] ?? '') ?> · <?= e(tanggal_indo($f['dibuat'])) ?></span></div>
                <?php if (boleh_terbitkan() || (int)$f['pengunggah_id'] === $saya['id']): ?>
                <form method="post" onsubmit="return confirm('Hapus foto ini?')">
                    <?= csrf_field() ?><input type="hidden" name="perintah" value="hapus"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (!$foto): ?><p class="text-muted">Belum ada foto.</p><?php endif; ?>
</div>
<?= paginasi($hal, $jumlah_hal, fn($i) => '?hal=' . $i) ?>
<?php require __DIR__ . '/_bawah.php'; ?>
