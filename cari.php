<?php
// Pencarian konten di seluruh modul publik.
require __DIR__ . '/includes/init.php';

$q = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 100));
$judul_halaman = $q !== '' ? 'Hasil pencarian: ' . $q : 'Pencarian';
$hasil = [];

if (mb_strlen($q) >= 3) {
    $pola = '%' . addcslashes($q, '%_\\') . '%';
    $sumber = [
        ['Berita', "SELECT judul, slug, COALESCE(NULLIF(ringkasan, ''), isi) AS teks, terbit_pada AS tgl, jenis FROM berita WHERE status = 'terbit' AND terbit_pada <= NOW() AND (judul LIKE ? OR isi LIKE ? OR ringkasan LIKE ?) ORDER BY terbit_pada DESC LIMIT 10", 3,
            fn($r) => url('berita.php?slug=' . urlencode($r['slug'])), fn($r) => $r['jenis'] === 'pengumuman' ? 'Pengumuman' : 'Berita'],
        ['Halaman', "SELECT judul, slug, isi AS teks, diperbarui AS tgl, kelompok FROM halaman WHERE tampil = 1 AND (judul LIKE ? OR isi LIKE ?) LIMIT 10", 2,
            fn($r) => $r['kelompok'] === 'profil' ? url('profil.php#' . $r['slug']) : ($r['kelompok'] === 'sorgum' ? url('potensi.php') : url('halaman.php?slug=' . urlencode($r['slug']))), fn($r) => $r['kelompok'] === 'profil' ? 'Profil Desa' : 'Halaman'],
        ['Potensi', "SELECT nama AS judul, slug, deskripsi AS teks, NULL AS tgl FROM potensi WHERE tampil = 1 AND (nama LIKE ? OR deskripsi LIKE ? OR dusun LIKE ?) LIMIT 10", 3,
            fn($r) => url('potensi.php?slug=' . urlencode($r['slug'])), fn($r) => 'Potensi'],
        ['Agenda', "SELECT judul, slug, deskripsi AS teks, mulai AS tgl FROM agenda WHERE tampil = 1 AND (judul LIKE ? OR deskripsi LIKE ? OR lokasi LIKE ?) ORDER BY mulai DESC LIMIT 10", 3,
            fn($r) => url('agenda.php?slug=' . urlencode($r['slug'])), fn($r) => 'Agenda'],
        ['Layanan', "SELECT nama AS judul, slug, CONCAT(COALESCE(ringkasan,''), ' ', COALESCE(persyaratan,'')) AS teks, NULL AS tgl FROM layanan WHERE tampil = 1 AND (nama LIKE ? OR ringkasan LIKE ? OR persyaratan LIKE ?) LIMIT 10", 3,
            fn($r) => url('layanan.php?slug=' . urlencode($r['slug']) . '#' . $r['slug']), fn($r) => 'Layanan'],
        ['Produk', "SELECT nama AS judul, slug, deskripsi AS teks, NULL AS tgl FROM produk WHERE tampil = 1 AND (nama LIKE ? OR deskripsi LIKE ? OR penjual LIKE ?) LIMIT 10", 3,
            fn($r) => url('produk.php?slug=' . urlencode($r['slug'])), fn($r) => 'Produk Warga'],
        ['Perangkat', "SELECT nama AS judul, jabatan AS teks, NULL AS tgl, '' AS slug FROM perangkat WHERE tampil = 1 AND (nama LIKE ? OR jabatan LIKE ?) LIMIT 10", 2,
            fn($r) => url('perangkat.php'), fn($r) => 'Perangkat Desa'],
    ];
    foreach ($sumber as [$nama, $sql, $n, $tautan, $label]) {
        foreach (db_semua($sql, array_fill(0, $n, $pola)) as $r) {
            $hasil[] = ['judul' => $r['judul'], 'teks' => potong($r['teks'] ?? '', 200), 'tgl' => $r['tgl'], 'url' => $tautan($r), 'label' => $label($r)];
        }
    }
}

// Tandai kata kunci (setelah di-escape)
function tandai(string $teks, string $q): string
{
    $aman = e($teks);
    return $q === '' ? $aman : preg_replace('/' . preg_quote(e($q), '/') . '/iu', '<mark>$0</mark>', $aman);
}

require __DIR__ . '/includes/header.php';
?>
<header class="kepala-halaman">
    <div class="container" style="max-width:860px">
        <h1>Pencarian</h1>
        <form class="d-flex gap-2 mt-3" method="get" role="search">
            <input type="search" name="q" class="form-control form-control-lg" placeholder="Ketik minimal 3 huruf, mis. sorgum, surat, agenda" value="<?= e($q) ?>" minlength="3" required aria-label="Kata kunci">
            <button class="btn btn-sorgum px-4"><i class="bi bi-search"></i><span class="visually-hidden">Cari</span></button>
        </form>
    </div>
</header>
<div class="container" style="max-width:860px">
    <?php if ($q !== '' && mb_strlen($q) < 3): ?>
        <p class="text-muted">Kata kunci minimal 3 huruf.</p>
    <?php elseif ($q !== ''): ?>
        <p class="text-muted"><?= count($hasil) ?> hasil untuk “<?= e($q) ?>”.</p>
        <?php foreach ($hasil as $h): ?>
        <div class="hasil-cari">
            <span class="lencana"><?= e($h['label']) ?></span>
            <?php if ($h['tgl']): ?><span class="meta ms-1"><?= e(tanggal_indo($h['tgl'])) ?></span><?php endif; ?>
            <h3><a href="<?= e($h['url']) ?>"><?= tandai($h['judul'], $q) ?></a></h3>
            <p class="meta mb-0"><?= tandai($h['teks'], $q) ?></p>
        </div>
        <?php endforeach; ?>
        <?php if (!$hasil): ?><p>Tidak ditemukan. Coba kata lain.</p><?php endif; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
