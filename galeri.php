<?php
require __DIR__ . '/includes/init.php';

$menu_aktif = 'informasi';
$judul_halaman = 'Galeri';
$per = 24;
$total = (int)db_nilai('SELECT COUNT(*) FROM galeri');
$jumlah_hal = max(1, (int)ceil($total / $per));
$hal = min(max(1, (int)($_GET['hal'] ?? 1)), $jumlah_hal);
$offset = ($hal - 1) * $per;
$foto = db_semua("SELECT judul, keterangan, gambar, dibuat FROM galeri ORDER BY dibuat DESC LIMIT $per OFFSET $offset");

require __DIR__ . '/includes/header.php';
?>
<header class="kepala-halaman">
    <div class="container"><div class="garis-bulir"></div><h1>Galeri Desa</h1></div>
</header>
<div class="container">
    <?php if (!$foto): ?><p class="text-muted">Belum ada foto.</p><?php endif; ?>
    <div class="row g-3">
        <?php foreach ($foto as $f): ?>
        <div class="col-6 col-md-4 col-lg-3">
            <a href="<?= e(url_gambar($f['gambar'])) ?>" class="galeri-item" data-bs-toggle="modal" data-bs-target="#modalFoto"
               data-src="<?= e(url_gambar($f['gambar'])) ?>" data-judul="<?= e($f['judul']) ?>" data-ket="<?= e($f['keterangan']) ?>">
                <img src="<?= e(url_gambar($f['gambar'])) ?>" alt="<?= e($f['judul']) ?>" loading="lazy">
            </a>
            <div class="small mt-1"><?= e($f['judul']) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?= paginasi($hal, $jumlah_hal, fn($i) => url('galeri.php?hal=' . $i)) ?>
</div>

<div class="modal fade" id="modalFoto" tabindex="-1" aria-labelledby="modalJudul" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h2 class="modal-title h5" id="modalJudul"></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body p-0"><img id="modalGambar" class="img-fluid w-100" alt=""></div>
            <div class="modal-footer justify-content-start"><p class="mb-0 text-muted" id="modalKet"></p></div>
        </div>
    </div>
</div>
<?php
$skrip_tambahan = <<<'JS'
<script>
document.getElementById('modalFoto').addEventListener('show.bs.modal', function (ev) {
    var a = ev.relatedTarget;
    document.getElementById('modalGambar').src = a.dataset.src;
    document.getElementById('modalGambar').alt = a.dataset.judul;
    document.getElementById('modalJudul').textContent = a.dataset.judul;
    document.getElementById('modalKet').textContent = a.dataset.ket || '';
});
</script>
JS;
require __DIR__ . '/includes/footer.php';
