<?php
// Halaman statis mandiri (kelompok 'lainnya'), mis. "Tentang Situs Ini".
require __DIR__ . '/includes/init.php';

$h = db_satu('SELECT * FROM halaman WHERE slug = ? AND tampil = 1', [(string)($_GET['slug'] ?? '')]);
if (!$h) {
    tidak_ditemukan();
}
if ($h['kelompok'] === 'profil') {
    header('Location: ' . url('profil.php#' . $h['slug']));
    exit;
}
if ($h['kelompok'] === 'sorgum') {
    alihkan('potensi.php');
}
$judul_halaman = $h['judul'];
$deskripsi_meta = potong($h['isi'] ?? '');
require __DIR__ . '/includes/header.php';
?>
<article class="container py-5" style="max-width:800px">
    <h1><?= e($h['judul']) ?></h1>
    <p class="meta">Diperbarui <?= e(tanggal_indo($h['diperbarui'])) ?></p>
    <div class="konten"><?= bersihkan_html($h['isi'] ?? '') ?></div>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
