<?php
require __DIR__ . '/includes/init.php';

$menu_aktif = 'produk';
$slug = (string)($_GET['slug'] ?? '');

if ($slug !== '') {
    $p = db_satu('SELECT * FROM produk WHERE slug = ? AND tampil = 1', [$slug]);
    if (!$p) {
        tidak_ditemukan('Produk tidak ditemukan', 'produk.php');
    }
    $judul_halaman = $p['nama'];
    $deskripsi_meta = potong($p['deskripsi'] ?? '');
    if ($p['gambar']) {
        $gambar_meta = url_gambar($p['gambar']);
    }
    $wa = tautan_wa($p['whatsapp'], 'Halo, saya tertarik dengan ' . $p['nama'] . ' dari situs ' . pengaturan('nama_desa') . '.');
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="container py-5">
        <a href="<?= url('produk.php') ?>" class="small"><i class="bi bi-arrow-left"></i> Semua produk</a>
        <div class="row g-4 g-lg-5 mt-1">
            <div class="col-md-5"><img src="<?= e(url_gambar($p['gambar'])) ?>" class="img-fluid rounded-4 w-100" style="aspect-ratio:1;object-fit:cover" alt="<?= e($p['nama']) ?>"></div>
            <div class="col-md-7">
                <span class="lencana <?= e($p['kategori']) ?>"><?= e(KATEGORI_PRODUK[$p['kategori']] ?? $p['kategori']) ?></span>
                <h1 class="mt-2"><?= e($p['nama']) ?></h1>
                <?php if ($p['harga']): ?><p class="fs-4 fw-semibold" style="color:var(--sorgum)"><?= e($p['harga']) ?></p><?php endif; ?>
                <?php if ($p['penjual']): ?><p class="mb-3"><i class="bi bi-shop"></i> <?= e($p['penjual']) ?></p><?php endif; ?>
                <div class="konten"><?= bersihkan_html($p['deskripsi'] ?? '') ?></div>
                <?php if ($wa): ?><a class="btn btn-success btn-lg mt-3" target="_blank" rel="noopener" href="<?= e($wa) ?>"><i class="bi bi-whatsapp"></i> Pesan lewat WhatsApp</a><?php endif; ?>
            </div>
        </div>
    </div>
    <?php
} else {
    $judul_halaman = 'Produk Warga';
    $kategori = (string)($_GET['kategori'] ?? '');
    if (!isset(KATEGORI_PRODUK[$kategori])) {
        $kategori = '';
    }
    $daftar = $kategori
        ? db_semua('SELECT * FROM produk WHERE tampil = 1 AND kategori = ? ORDER BY dibuat DESC', [$kategori])
        : db_semua('SELECT * FROM produk WHERE tampil = 1 ORDER BY dibuat DESC');
    $kategori_ada = db_semua('SELECT DISTINCT kategori FROM produk WHERE tampil = 1');
    require __DIR__ . '/includes/header.php';
    ?>
    <header class="kepala-halaman">
        <div class="container"><div class="garis-bulir"></div><h1>Etalase Produk Warga</h1>
        <p class="mt-2 mb-0 text-muted">Olahan sorgum, hasil tani, dan usaha warga <?= e(pengaturan('nama_desa')) ?>. Pemesanan langsung kepada penjual.</p></div>
    </header>
    <div class="container">
        <?php if (count($kategori_ada) > 1): ?>
        <div class="filter-kategori d-flex flex-wrap gap-2 mb-4">
            <a class="btn btn-sm <?= $kategori === '' ? 'btn-sorgum' : 'btn-outline-sorgum' ?>" href="<?= url('produk.php') ?>">Semua</a>
            <?php foreach ($kategori_ada as $k): ?>
            <a class="btn btn-sm <?= $kategori === $k['kategori'] ? 'btn-sorgum' : 'btn-outline-sorgum' ?>" href="<?= url('produk.php?kategori=' . urlencode($k['kategori'])) ?>"><?= e(KATEGORI_PRODUK[$k['kategori']] ?? $k['kategori']) ?></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if (!$daftar): ?><p class="text-muted">Belum ada produk.</p><?php endif; ?>
        <div class="row g-3">
            <?php foreach ($daftar as $p): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <article class="kartu"><a class="tautan-kartu" href="<?= url('produk.php?slug=' . urlencode($p['slug'])) ?>">
                    <img class="sampul persegi" src="<?= e(url_gambar($p['gambar'])) ?>" alt="" loading="lazy">
                    <div class="isi">
                        <h3 class="h6 mb-1"><?= e($p['nama']) ?></h3>
                        <?php if ($p['harga']): ?><div class="fw-semibold small" style="color:var(--sorgum)"><?= e($p['harga']) ?></div><?php endif; ?>
                        <?php if ($p['penjual']): ?><div class="meta"><?= e($p['penjual']) ?></div><?php endif; ?>
                    </div>
                </a></article>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="small text-muted mt-4">Ingin produk Anda tampil di sini? Hubungi kantor desa atau tim pengelola situs.</p>
    </div>
    <?php
}
require __DIR__ . '/includes/footer.php';
