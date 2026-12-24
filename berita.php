<?php
require __DIR__ . '/includes/init.php';

$menu_aktif = 'informasi';
$slug = (string)($_GET['slug'] ?? '');

if ($slug !== '') {
    // ---------- Detail ----------
    $b = db_satu("SELECT b.*, p.nama AS penulis FROM berita b LEFT JOIN pengguna p ON p.id = b.penulis_id
                  WHERE b.slug = ? AND b.status = 'terbit' AND b.terbit_pada <= NOW()", [$slug]);
    if (!$b) {
        tidak_ditemukan('Berita tidak ditemukan', 'berita.php');
    }
    $judul_halaman = $b['judul'];
    $deskripsi_meta = $b['ringkasan'] ?: potong($b['isi'] ?? '');
    if ($b['gambar']) {
        $gambar_meta = url_gambar($b['gambar']);
    }
    $lainnya = db_semua("SELECT judul, slug, terbit_pada FROM berita WHERE status = 'terbit' AND terbit_pada <= NOW() AND id <> ? AND jenis = ? ORDER BY terbit_pada DESC LIMIT 4", [$b['id'], $b['jenis']]);
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="container py-5">
        <div class="row g-4 g-lg-5">
            <article class="col-lg-8">
                <a href="<?= url('berita.php' . ($b['jenis'] === 'pengumuman' ? '?jenis=pengumuman' : '')) ?>" class="small"><i class="bi bi-arrow-left"></i> Semua <?= $b['jenis'] === 'pengumuman' ? 'pengumuman' : 'berita' ?></a>
                <div class="mt-3"><span class="lencana <?= e($b['jenis']) ?>"><?= $b['jenis'] === 'pengumuman' ? 'Pengumuman' : 'Berita' ?></span></div>
                <h1 class="mt-2"><?= e($b['judul']) ?></h1>
                <p class="meta"><?= e(tanggal_indo($b['terbit_pada'], true)) ?><?= $b['penulis'] ? ' · ' . e($b['penulis']) : '' ?></p>
                <?php if ($b['gambar']): ?><img src="<?= e(url_gambar($b['gambar'])) ?>" class="img-fluid rounded-4 my-3" alt=""><?php endif; ?>
                <div class="konten"><?= bersihkan_html($b['isi'] ?? '') ?></div>
                <div class="mt-4 d-flex gap-2 flex-wrap">
                    <a class="btn btn-sm btn-success" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode($b['judul'] . ' ' . url('berita.php?slug=' . $b['slug'])) ?>"><i class="bi bi-whatsapp"></i> Bagikan</a>
                </div>
            </article>
            <aside class="col-lg-4">
                <?php if ($lainnya): ?>
                <h2 class="h5">Lainnya</h2>
                <ul class="list-unstyled">
                    <?php foreach ($lainnya as $l): ?>
                    <li class="mb-3"><a href="<?= url('berita.php?slug=' . urlencode($l['slug'])) ?>"><?= e($l['judul']) ?></a><div class="meta"><?= e(tanggal_indo($l['terbit_pada'])) ?></div></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </aside>
        </div>
    </div>
    <?php
} else {
    // ---------- Daftar ----------
    $jenis = ($_GET['jenis'] ?? '') === 'pengumuman' ? 'pengumuman' : 'berita';
    $judul_halaman = $jenis === 'pengumuman' ? 'Pengumuman' : 'Berita';
    $per = 9;
    $total = (int)db_nilai("SELECT COUNT(*) FROM berita WHERE status = 'terbit' AND terbit_pada <= NOW() AND jenis = ?", [$jenis]);
    $jumlah_hal = max(1, (int)ceil($total / $per));
    $hal = min(max(1, (int)($_GET['hal'] ?? 1)), $jumlah_hal);
    $offset = ($hal - 1) * $per;
    $daftar = db_semua("SELECT judul, slug, ringkasan, isi, gambar, terbit_pada FROM berita WHERE status = 'terbit' AND terbit_pada <= NOW() AND jenis = ?
                        ORDER BY terbit_pada DESC LIMIT $per OFFSET $offset", [$jenis]);
    require __DIR__ . '/includes/header.php';
    ?>
    <header class="kepala-halaman">
        <div class="container">
            <div class="garis-bulir"></div><h1><?= $jenis === 'pengumuman' ? 'Pengumuman' : 'Berita Desa' ?></h1>
            <ul class="nav nav-pills mt-3">
                <li class="nav-item"><a class="nav-link<?= $jenis === 'berita' ? ' active bg-dark' : '' ?>" href="<?= url('berita.php') ?>">Berita</a></li>
                <li class="nav-item"><a class="nav-link<?= $jenis === 'pengumuman' ? ' active bg-dark' : '' ?>" href="<?= url('berita.php?jenis=pengumuman') ?>">Pengumuman</a></li>
            </ul>
        </div>
    </header>
    <div class="container">
        <?php if (!$daftar): ?><p class="text-muted">Belum ada <?= $jenis ?> yang diterbitkan.</p><?php endif; ?>
        <div class="row g-4">
            <?php foreach ($daftar as $b): ?>
            <div class="col-sm-6 col-lg-4">
                <article class="kartu"><a class="tautan-kartu" href="<?= url('berita.php?slug=' . urlencode($b['slug'])) ?>">
                    <img class="sampul" src="<?= e(url_gambar($b['gambar'])) ?>" alt="" loading="lazy">
                    <div class="isi">
                        <div class="meta mb-1"><?= e(tanggal_indo($b['terbit_pada'])) ?></div>
                        <h3><?= e($b['judul']) ?></h3>
                        <p class="meta mb-0"><?= e($b['ringkasan'] ?: potong($b['isi'] ?? '', 120)) ?></p>
                    </div>
                </a></article>
            </div>
            <?php endforeach; ?>
        </div>
        <?= paginasi($hal, $jumlah_hal, fn($i) => url('berita.php?hal=' . $i . ($jenis === 'pengumuman' ? '&jenis=pengumuman' : ''))) ?>
    </div>
    <?php
}
require __DIR__ . '/includes/footer.php';
