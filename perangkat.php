<?php
require __DIR__ . '/includes/init.php';

$menu_aktif = 'profil';
$judul_halaman = 'Perangkat & Lembaga Desa';
$semua = db_semua('SELECT nama, jabatan, lembaga, foto, kontak FROM perangkat WHERE tampil = 1 ORDER BY urutan, id');
$per_lembaga = [];
foreach ($semua as $p) {
    $per_lembaga[$p['lembaga']][] = $p;
}

require __DIR__ . '/includes/header.php';
?>
<header class="kepala-halaman">
    <div class="container">
        <div class="garis-bulir"></div>
        <h1>Perangkat &amp; Lembaga Desa</h1>
        <p class="mt-2 mb-0 text-muted">Pemerintah Desa dan lembaga kemasyarakatan <?= e(pengaturan('nama_desa')) ?>.</p>
    </div>
</header>
<div class="container">
    <?php if (!$per_lembaga): ?><p class="text-muted">Direktori belum diisi.</p><?php endif; ?>
    <?php foreach (LEMBAGA_DESA as $kunci => $label): if (empty($per_lembaga[$kunci])) continue; ?>
    <section class="mb-5">
        <h2 class="h4 mb-3"><?= e($label) ?></h2>
        <div class="row g-3">
            <?php foreach ($per_lembaga[$kunci] as $p): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="kartu kartu-orang">
                    <img src="<?= e(url_gambar($p['foto'], 'assets/img/orang.svg')) ?>" alt="<?= e($p['nama']) ?>" loading="lazy">
                    <div class="nama"><?= e($p['nama']) ?></div>
                    <div class="jabatan"><?= e($p['jabatan']) ?></div>
                    <?php if ($p['kontak']): ?><div class="small mt-1"><i class="bi bi-telephone"></i> <?= e($p['kontak']) ?></div><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
