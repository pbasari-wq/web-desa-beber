<?php
require __DIR__ . '/includes/init.php';

$menu_aktif = 'profil';
$judul_halaman = 'Profil Desa';
$bagian = db_semua("SELECT judul, slug, isi FROM halaman WHERE kelompok = 'profil' AND tampil = 1 ORDER BY urutan, id");

require __DIR__ . '/includes/header.php';
?>
<header class="kepala-halaman">
    <div class="container">
        <div class="garis-bulir"></div>
        <h1>Profil <?= e(pengaturan('nama_desa')) ?></h1>
        <p class="mt-2 mb-0 text-muted"><?= e(pengaturan('kecamatan')) ?>, <?= e(pengaturan('kabupaten')) ?>, <?= e(pengaturan('provinsi')) ?></p>
    </div>
</header>
<div class="container">
    <div class="row g-4">
        <aside class="col-lg-3">
            <nav class="list-group sticky-lg-top" style="top:90px" aria-label="Bagian profil">
                <?php foreach ($bagian as $b): ?>
                <a class="list-group-item list-group-item-action" href="#<?= e($b['slug']) ?>"><?= e($b['judul']) ?></a>
                <?php endforeach; ?>
                <a class="list-group-item list-group-item-action" href="<?= url('perangkat.php') ?>">Perangkat &amp; Lembaga <i class="bi bi-arrow-right small"></i></a>
            </nav>
        </aside>
        <div class="col-lg-9">
            <?php foreach ($bagian as $b): ?>
            <section id="<?= e($b['slug']) ?>" class="mb-5" style="scroll-margin-top:90px">
                <h2 class="h3"><?= e($b['judul']) ?></h2>
                <div class="konten"><?= bersihkan_html($b['isi'] ?? '') ?></div>
            </section>
            <?php endforeach; ?>
            <?php if (!$bagian): ?><p class="text-muted">Profil desa belum diisi.</p><?php endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
