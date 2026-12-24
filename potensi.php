<?php
require __DIR__ . '/includes/init.php';

$menu_aktif = 'potensi';
$pakai_peta = true;
$slug = (string)($_GET['slug'] ?? '');

// ---------- Detail satu potensi ----------
if ($slug !== '') {
    $p = db_satu('SELECT * FROM potensi WHERE slug = ? AND tampil = 1', [$slug]);
    if (!$p) {
        tidak_ditemukan('Potensi tidak ditemukan', 'potensi.php');
    }
    $judul_halaman = $p['nama'];
    $deskripsi_meta = potong($p['deskripsi'] ?? '');
    if ($p['gambar']) {
        $gambar_meta = url_gambar($p['gambar']);
    }
    $titik = ($p['lintang'] !== null && $p['bujur'] !== null)
        ? [['nama' => $p['nama'], 'kategori' => $p['kategori'], 'lat' => (float)$p['lintang'], 'lng' => (float)$p['bujur'], 'url' => '']]
        : [];
    require __DIR__ . '/includes/header.php';
    ?>
    <header class="kepala-halaman">
        <div class="container">
            <a href="<?= url('potensi.php') ?>" class="small"><i class="bi bi-arrow-left"></i> Semua potensi</a>
            <h1 class="mt-2"><?= e($p['nama']) ?></h1>
            <div class="mt-2"><span class="lencana <?= e($p['kategori']) ?>"><?= e(label_kategori($p['kategori'])) ?></span>
            <?php if ($p['dusun']): ?><span class="meta ms-2"><i class="bi bi-geo"></i> <?= e($p['dusun']) ?></span><?php endif; ?></div>
        </div>
    </header>
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-7">
                <?php if ($p['gambar']): ?><img src="<?= e(url_gambar($p['gambar'])) ?>" class="img-fluid rounded-4 mb-4" alt="<?= e($p['nama']) ?>"><?php endif; ?>
                <div class="konten"><?= bersihkan_html($p['deskripsi'] ?? '') ?></div>
                <?php if ($p['kontak']): ?><p class="mt-3"><i class="bi bi-person-lines-fill"></i> Kontak: <?= e($p['kontak']) ?></p><?php endif; ?>
            </div>
            <div class="col-lg-5">
                <?php if ($titik): ?>
                <div id="peta" style="height:340px"></div>
                <a class="btn btn-outline-sorgum btn-sm mt-2" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e($p['lintang'] . ',' . $p['bujur']) ?>"><i class="bi bi-sign-turn-right"></i> Petunjuk arah</a>
                <?php else: ?>
                <p class="text-muted small">Lokasi di peta belum ditandai.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
} else {
    // ---------- Profil sorgum + data + peta semua potensi ----------
    $judul_halaman = 'Potensi Sorgum';
    $pakai_grafik = true;
    $profil_sorgum = db_semua("SELECT judul, isi FROM halaman WHERE kelompok = 'sorgum' AND tampil = 1 ORDER BY urutan, id");
    $semua = db_semua('SELECT nama, slug, kategori, dusun, deskripsi, gambar, lintang, bujur FROM potensi WHERE tampil = 1 ORDER BY kategori, nama');
    $titik = [];
    foreach ($semua as $p) {
        if ($p['lintang'] !== null && $p['bujur'] !== null) {
            $titik[] = ['nama' => $p['nama'], 'kategori' => $p['kategori'], 'lat' => (float)$p['lintang'], 'lng' => (float)$p['bujur'],
                'url' => url('potensi.php?slug=' . urlencode($p['slug']))];
        }
    }
    $kategori_ada = array_values(array_unique(array_column($semua, 'kategori')));

    // Data tingkat desa (dusun kosong) untuk grafik; data per dusun ditampilkan sebagai tabel
    $data_desa = [];
    foreach (db_semua("SELECT * FROM data_potensi WHERE COALESCE(dusun, '') = '' ORDER BY kelompok, urutan, id") as $d) {
        $data_desa[$d['kelompok']][] = $d;
    }
    $data_dusun = db_semua("SELECT * FROM data_potensi WHERE COALESCE(dusun, '') <> '' ORDER BY dusun, kelompok, urutan");
    $sumber_data = array_values(array_unique(array_filter(array_map(fn($d) => trim(($d['sumber'] ?? '')), array_merge(...array_values($data_desa ?: [[]]))))));

    require __DIR__ . '/includes/header.php';
    ?>
    <header class="kepala-halaman">
        <div class="container">
            <div class="garis-bulir"></div>
            <h1>Potensi Kawasan Eduwisata Sorgum</h1>
            <p class="mb-0 mt-2 text-muted">Data lahan, air, ternak, dan sumber daya manusia sebagai dasar perencanaan, serta peta sebaran titik potensi.</p>
        </div>
    </header>
    <div class="container">
        <?php foreach ($profil_sorgum as $ps): ?>
        <section class="row g-4 mb-5 align-items-start">
            <div class="col-lg-8">
                <h2 class="h3"><?= e($ps['judul']) ?></h2>
                <div class="konten"><?= bersihkan_html($ps['isi'] ?? '') ?></div>
            </div>
            <div class="col-lg-4 d-none d-lg-block text-center">
                <img src="<?= url('assets/img/sorgum-hias.svg') ?>" alt="" style="width:200px;opacity:.85">
            </div>
        </section>
        <?php endforeach; ?>

        <?php if ($data_desa): ?>
        <section class="mb-5">
            <div class="garis-bulir"></div>
            <h2 class="judul-bagian">Data Potensi Desa</h2>
            <p class="sub-bagian"><?= $sumber_data ? 'Sumber: ' . e(implode('; ', $sumber_data)) . '.' : '' ?> Data per dusun dilengkapi setelah survei lapangan.</p>
            <div class="row g-4">
                <?php foreach (KELOMPOK_DATA as $k => $label): if (empty($data_desa[$k])) continue; $satuan = $data_desa[$k][0]['satuan']; ?>
                <div class="col-md-6">
                    <div class="kartu-grafik">
                        <h3><?= e($label) ?></h3>
                        <p class="meta mb-2">Satuan: <?= e($satuan) ?></p>
                        <div class="wadah-grafik" style="height:<?= 40 + 38 * count($data_desa[$k]) ?>px">
                            <canvas data-grafik="<?= e($k) ?>" aria-label="Grafik <?= e($label) ?>" role="img"></canvas>
                        </div>
                        <details class="mt-2"><summary class="small">Lihat tabel</summary>
                            <table class="table table-sm mt-2 mb-0">
                                <?php foreach ($data_desa[$k] as $d): ?><tr><td><?= e($d['indikator']) ?></td><td class="text-end"><?= e(angka($d['nilai'])) ?> <?= e($d['satuan']) ?></td></tr><?php endforeach; ?>
                            </table>
                        </details>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if ($data_dusun): ?>
            <h3 class="h5 mt-4">Rincian per dusun</h3>
            <div class="table-responsive"><table class="table table-sm bg-white">
                <thead><tr><th>Dusun</th><th>Kelompok</th><th>Indikator</th><th class="text-end">Nilai</th></tr></thead>
                <?php foreach ($data_dusun as $d): ?><tr><td><?= e($d['dusun']) ?></td><td><?= e(KELOMPOK_DATA[$d['kelompok']] ?? $d['kelompok']) ?></td><td><?= e($d['indikator']) ?></td><td class="text-end"><?= e(angka($d['nilai'])) ?> <?= e($d['satuan']) ?></td></tr><?php endforeach; ?>
            </table></div>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <section>
            <div class="garis-bulir"></div>
            <h2 class="judul-bagian">Peta Sebaran Potensi</h2>
            <p class="sub-bagian">Lahan, rumah olahan, UMKM, titik kunjungan belajar, dan situs bersejarah.</p>
            <div class="filter-kategori d-flex flex-wrap gap-2 mb-3">
                <button class="btn btn-sorgum btn-sm" data-kategori="">Semua</button>
                <?php foreach ($kategori_ada as $k): ?>
                <button class="btn btn-outline-sorgum btn-sm" data-kategori="<?= e($k) ?>"><?= e(label_kategori($k)) ?></button>
                <?php endforeach; ?>
            </div>
            <div id="peta" class="mb-4"></div>
            <div class="row g-4">
                <?php foreach ($semua as $p): ?>
                <div class="col-sm-6 col-lg-4 item-potensi" data-kategori="<?= e($p['kategori']) ?>">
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
    </div>
    <?php
    $grafik = [];
    foreach ($data_desa as $k => $baris) {
        $grafik[$k] = ['label' => array_column($baris, 'indikator'), 'nilai' => array_map('floatval', array_column($baris, 'nilai')), 'satuan' => $baris[0]['satuan']];
    }
}

$data_halaman = json_encode([
    'pusat' => [(float)pengaturan('peta_lintang', '-6.83'), (float)pengaturan('peta_bujur', '108.505')],
    'zoom' => (int)pengaturan('peta_zoom', '14'),
    'titik' => $titik,
    'grafik' => $grafik ?? new stdClass(),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

$skrip_tambahan = '<script>window.DATA_POTENSI = ' . $data_halaman . ';</script><script src="' . url('assets/js/potensi.js') . '?v=' . VERSI_APLIKASI . '"></script>';
require __DIR__ . '/includes/footer.php';
