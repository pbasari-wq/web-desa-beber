<?php
require __DIR__ . '/includes/init.php';

$menu_aktif = 'beranda';
$pengumuman = db_semua("SELECT judul, slug FROM berita WHERE status = 'terbit' AND terbit_pada <= NOW() AND jenis = 'pengumuman' ORDER BY terbit_pada DESC LIMIT 2");
$berita_terbaru = db_semua("SELECT judul, slug, jenis, ringkasan, isi, gambar, terbit_pada FROM berita WHERE status = 'terbit' AND terbit_pada <= NOW() AND jenis = 'berita' ORDER BY terbit_pada DESC LIMIT 3");
$potensi_unggulan = db_semua('SELECT nama, slug, kategori, deskripsi, gambar FROM potensi WHERE tampil = 1 ORDER BY id LIMIT 3');
$agenda = db_semua('SELECT judul, slug, mulai, lokasi FROM agenda WHERE tampil = 1 AND COALESCE(selesai, mulai) >= CURDATE() ORDER BY mulai LIMIT 3');
$produk = db_semua('SELECT nama, slug, kategori, harga, gambar FROM produk WHERE tampil = 1 ORDER BY dibuat DESC LIMIT 4');
$statistik = [
    ['bi-bounding-box', pengaturan('stat_luas'), 'Luas wilayah'],
    ['bi-people', pengaturan('stat_penduduk'), 'Penduduk'],
    ['bi-house-door', pengaturan('stat_kk'), 'Kepala keluarga'],
    ['bi-signpost-split', pengaturan('stat_wilayah'), 'Wilayah'],
];

require __DIR__ . '/includes/header.php';
?>
<?php if ($pengumuman): ?>
<div class="pita-pengumuman py-2">
    <div class="container small d-flex flex-wrap gap-2 align-items-center">
        <span class="lencana pengumuman"><i class="bi bi-megaphone"></i> Pengumuman</span>
        <?php foreach ($pengumuman as $i => $p): ?>
        <?= $i ? '<span class="text-muted">·</span>' : '' ?><a href="<?= url('berita.php?slug=' . urlencode($p['slug'])) ?>"><?= e($p['judul']) ?></a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<section class="hero">
    <img src="<?= url('assets/img/sorgum-hias.svg') ?>" class="hero-hias" alt="">
    <div class="container position-relative">
        <p class="text-uppercase small fw-semibold mb-2 label-atas"><?= e(pengaturan('kecamatan')) ?> · <?= e(pengaturan('kabupaten')) ?></p>
        <h1 class="mb-3">Selamat datang di <?= e(pengaturan('nama_desa')) ?></h1>
        <p class="lead mb-4"><?= e(pengaturan('tentang_singkat')) ?></p>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= url('potensi.php') ?>" class="btn btn-light btn-lg"><i class="bi bi-map"></i> Peta Potensi Sorgum</a>
            <a href="<?= url('layanan.php') ?>" class="btn btn-outline-light btn-lg">Layanan Desa</a>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="row g-3">
        <?php foreach ($statistik as [$ikon, $nilai, $label]): if ($nilai === '') continue; ?>
        <div class="col-6 col-md-3"><div class="blok-angka"><div class="angka"><?= e($nilai) ?></div><div class="label"><i class="bi <?= $ikon ?>"></i> <?= e($label) ?></div></div></div>
        <?php endforeach; ?>
    </div>
</section>

<section class="container pb-4">
    <div class="kepala-bagian">
        <div><div class="garis-bulir"></div><h2 class="judul-bagian">Potensi Kawasan Eduwisata Sorgum</h2>
        <p class="sub-bagian">Lahan, olahan pangan, dan titik kunjungan belajar di <?= e(pengaturan('nama_desa')) ?>.</p></div>
        <a href="<?= url('potensi.php') ?>" class="btn btn-outline-sorgum">Lihat peta &amp; data <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">
        <?php foreach ($potensi_unggulan as $p): ?>
        <div class="col-md-4">
            <article class="kartu"><a class="tautan-kartu" href="<?= url('potensi.php?slug=' . urlencode($p['slug'])) ?>">
                <img class="sampul" src="<?= e(url_gambar($p['gambar'])) ?>" alt="" loading="lazy">
                <div class="isi">
                    <span class="lencana <?= e($p['kategori']) ?>"><?= e(label_kategori($p['kategori'])) ?></span>
                    <h3 class="mt-2"><?= e($p['nama']) ?></h3>
                    <p class="meta mb-0"><?= e(potong($p['deskripsi'] ?? '', 110)) ?></p>
                </div>
            </a></article>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="container py-5">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-8">
            <div class="kepala-bagian">
                <div><div class="garis-bulir"></div><h2 class="judul-bagian">Kabar Desa</h2></div>
                <a href="<?= url('berita.php') ?>" class="small">Semua berita <i class="bi bi-arrow-right"></i></a>
            </div>
            <?php if (!$berita_terbaru): ?><p class="text-muted">Belum ada berita yang diterbitkan.</p><?php endif; ?>
            <div class="row g-4">
                <?php foreach ($berita_terbaru as $b): ?>
                <div class="col-md-6 col-xl-4">
                    <article class="kartu"><a class="tautan-kartu" href="<?= url('berita.php?slug=' . urlencode($b['slug'])) ?>">
                        <img class="sampul" src="<?= e(url_gambar($b['gambar'])) ?>" alt="" loading="lazy">
                        <div class="isi">
                            <div class="meta mb-1"><?= e(tanggal_indo($b['terbit_pada'])) ?></div>
                            <h3><?= e($b['judul']) ?></h3>
                            <p class="meta mb-0"><?= e($b['ringkasan'] ?: potong($b['isi'] ?? '', 110)) ?></p>
                        </div>
                    </a></article>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="kepala-bagian">
                <div><div class="garis-bulir"></div><h2 class="judul-bagian">Agenda</h2></div>
                <a href="<?= url('agenda.php') ?>" class="small">Semua agenda <i class="bi bi-arrow-right"></i></a>
            </div>
            <?php if (!$agenda): ?><p class="text-muted">Belum ada agenda mendatang.</p><?php endif; ?>
            <div class="d-grid gap-3">
                <?php foreach ($agenda as $a): $t = strtotime($a['mulai']); ?>
                <a class="item-agenda" href="<?= url('agenda.php?slug=' . urlencode($a['slug'])) ?>">
                    <div class="tanggal-agenda"><span class="tgl"><?= date('j', $t) ?></span><span class="bln"><?= e(mb_substr(NAMA_BULAN[(int)date('n', $t)], 0, 3)) ?> <?= date('y', $t) ?></span></div>
                    <div><h3><?= e($a['judul']) ?></h3><div class="meta"><i class="bi bi-clock"></i> <?= e(jam($a['mulai'])) ?> WIB<?= $a['lokasi'] ? ' · ' . e($a['lokasi']) : '' ?></div></div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php if ($produk): ?>
<section class="container pb-4">
    <div class="kepala-bagian">
        <div><div class="garis-bulir"></div><h2 class="judul-bagian">Produk Warga</h2>
        <p class="sub-bagian">Hasil olahan dan usaha warga <?= e(pengaturan('nama_desa')) ?>.</p></div>
        <a href="<?= url('produk.php') ?>" class="btn btn-outline-sorgum">Lihat etalase <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3">
        <?php foreach ($produk as $p): ?>
        <div class="col-6 col-md-3">
            <article class="kartu"><a class="tautan-kartu" href="<?= url('produk.php?slug=' . urlencode($p['slug'])) ?>">
                <img class="sampul persegi" src="<?= e(url_gambar($p['gambar'])) ?>" alt="" loading="lazy">
                <div class="isi"><h3 class="h6 mb-1"><?= e($p['nama']) ?></h3><?php if ($p['harga']): ?><div class="meta"><?= e($p['harga']) ?></div><?php endif; ?></div>
            </a></article>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
