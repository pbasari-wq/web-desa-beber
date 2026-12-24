<?php
require __DIR__ . '/includes/init.php';

$menu_aktif = 'informasi';
$slug = (string)($_GET['slug'] ?? '');

function blok_tanggal(string $mulai, bool $lewat = false): string
{
    $t = strtotime($mulai);
    return '<div class="tanggal-agenda' . ($lewat ? ' lewat' : '') . '"><span class="tgl">' . date('j', $t) . '</span><span class="bln">'
        . e(mb_substr(NAMA_BULAN[(int)date('n', $t)], 0, 3)) . ' ' . date('y', $t) . '</span></div>';
}

function waktu_agenda(array $a): string
{
    $s = tanggal_indo($a['mulai'], true) . ', ' . jam($a['mulai']);
    if ($a['selesai']) {
        $s .= date('Y-m-d', strtotime($a['selesai'])) === date('Y-m-d', strtotime($a['mulai']))
            ? '–' . jam($a['selesai'])
            : ' s.d. ' . tanggal_indo($a['selesai']) . ', ' . jam($a['selesai']);
    }
    return $s . ' WIB';
}

if ($slug !== '') {
    $a = db_satu('SELECT * FROM agenda WHERE slug = ? AND tampil = 1', [$slug]);
    if (!$a) {
        tidak_ditemukan('Agenda tidak ditemukan', 'agenda.php');
    }
    $judul_halaman = $a['judul'];
    $deskripsi_meta = potong($a['deskripsi'] ?? '');
    require __DIR__ . '/includes/header.php';
    ?>
    <article class="container py-5" style="max-width:820px">
        <a href="<?= url('agenda.php') ?>" class="small"><i class="bi bi-arrow-left"></i> Semua agenda</a>
        <div class="d-flex gap-3 align-items-start mt-3">
            <?= blok_tanggal($a['mulai'], strtotime($a['selesai'] ?? $a['mulai']) < time()) ?>
            <div>
                <h1 class="h2 mb-2"><?= e($a['judul']) ?></h1>
                <p class="mb-1"><i class="bi bi-clock"></i> <?= e(waktu_agenda($a)) ?></p>
                <?php if ($a['lokasi']): ?><p class="mb-1"><i class="bi bi-geo-alt"></i> <?= e($a['lokasi']) ?></p><?php endif; ?>
                <?php if ($a['penyelenggara']): ?><p class="mb-1"><i class="bi bi-people"></i> <?= e($a['penyelenggara']) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="konten mt-4"><?= bersihkan_html($a['deskripsi'] ?? '') ?></div>
    </article>
    <?php
} else {
    $judul_halaman = 'Agenda Kegiatan';
    $mendatang = db_semua('SELECT * FROM agenda WHERE tampil = 1 AND COALESCE(selesai, mulai) >= NOW() ORDER BY mulai');
    $lalu = db_semua('SELECT * FROM agenda WHERE tampil = 1 AND COALESCE(selesai, mulai) < NOW() ORDER BY mulai DESC LIMIT 20');
    require __DIR__ . '/includes/header.php';
    ?>
    <header class="kepala-halaman">
        <div class="container"><div class="garis-bulir"></div><h1>Agenda Kegiatan</h1>
        <p class="mt-2 mb-0 text-muted">Kegiatan pemerintah desa, lembaga, dan warga <?= e(pengaturan('nama_desa')) ?>.</p></div>
    </header>
    <div class="container">
        <h2 class="h4 mb-3">Mendatang</h2>
        <?php if (!$mendatang): ?><p class="text-muted">Belum ada agenda mendatang.</p><?php endif; ?>
        <div class="row g-3 mb-5">
            <?php foreach ($mendatang as $a): ?>
            <div class="col-lg-6">
                <a class="item-agenda h-100" href="<?= url('agenda.php?slug=' . urlencode($a['slug'])) ?>">
                    <?= blok_tanggal($a['mulai']) ?>
                    <div><h3><?= e($a['judul']) ?></h3>
                    <div class="meta"><i class="bi bi-clock"></i> <?= e(waktu_agenda($a)) ?></div>
                    <?php if ($a['lokasi']): ?><div class="meta"><i class="bi bi-geo-alt"></i> <?= e($a['lokasi']) ?></div><?php endif; ?></div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if ($lalu): ?>
        <h2 class="h4 mb-3">Sudah berlangsung</h2>
        <div class="row g-3">
            <?php foreach ($lalu as $a): ?>
            <div class="col-lg-6">
                <a class="item-agenda h-100" href="<?= url('agenda.php?slug=' . urlencode($a['slug'])) ?>">
                    <?= blok_tanggal($a['mulai'], true) ?>
                    <div><h3><?= e($a['judul']) ?></h3><div class="meta"><?= e(tanggal_indo($a['mulai'])) ?><?= $a['lokasi'] ? ' · ' . e($a['lokasi']) : '' ?></div></div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php
}
require __DIR__ . '/includes/footer.php';
