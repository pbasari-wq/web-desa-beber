<?php
require dirname(__DIR__) . '/includes/init.php';
require ROOT . '/includes/cadangan.php';
wajib_login();

$judul_admin = 'Dasbor';
$menu_admin = 'dasbor';
$saya = pengguna_aktif();

// Cadangan database otomatis mingguan (hanya saat admin membuka dasbor)
if (peran() === 'admin' && ($nama = cadangan_otomatis_bila_perlu())) {
    flash('info', 'Cadangan database mingguan dibuat otomatis: ' . $nama);
}

$sandi_bawaan = password_verify('GantiSandi123!', (string)db_nilai('SELECT sandi_hash FROM pengguna WHERE id = ?', [$saya['id']]));
$antrean_list = boleh_terbitkan()
    ? db_semua("SELECT b.id, b.judul, b.jenis, b.diperbarui, p.nama AS penulis FROM berita b LEFT JOIN pengguna p ON p.id = b.penulis_id WHERE b.status = 'menunggu' ORDER BY b.diperbarui")
    : [];
$tulisan_saya = db_semua('SELECT id, judul, status, catatan_verifikasi, diperbarui FROM berita WHERE penulis_id = ? ORDER BY diperbarui DESC LIMIT 6', [$saya['id']]);

$kartu = [];
if (boleh('berita')) {
    $kartu[] = ['Berita terbit', db_nilai("SELECT COUNT(*) FROM berita WHERE status = 'terbit'"), 'admin/berita.php', 'bi-newspaper'];
}
if (boleh('agenda')) {
    $kartu[] = ['Agenda mendatang', db_nilai('SELECT COUNT(*) FROM agenda WHERE COALESCE(selesai, mulai) >= NOW()'), 'admin/agenda.php', 'bi-calendar-event'];
}
if (boleh('potensi')) {
    $kartu[] = ['Titik potensi', db_nilai('SELECT COUNT(*) FROM potensi'), 'admin/potensi.php', 'bi-geo-alt'];
}
if (boleh('produk')) {
    $kartu[] = ['Produk warga', db_nilai('SELECT COUNT(*) FROM produk WHERE tampil = 1'), 'admin/produk.php', 'bi-basket'];
}
if (boleh('galeri')) {
    $kartu[] = ['Foto galeri', db_nilai('SELECT COUNT(*) FROM galeri'), 'admin/galeri.php', 'bi-images'];
}
if (boleh('pesan')) {
    $kartu[] = ['Pesan belum dibaca', db_nilai('SELECT COUNT(*) FROM pesan WHERE dibaca = 0'), 'admin/pesan.php', 'bi-envelope'];
}
$label_status = ['draf' => 'Draf', 'menunggu' => 'Menunggu verifikasi', 'terbit' => 'Tayang'];

require __DIR__ . '/_atas.php';
?>
<?php if ($sandi_bawaan): ?>
<div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> Anda masih memakai kata sandi bawaan. <a href="<?= url('admin/akun.php') ?>">Ganti sekarang</a>.</div>
<?php endif; ?>
<p class="text-muted">Selamat datang, <?= e($saya['nama']) ?>.</p>

<div class="row g-3 mb-4">
    <?php foreach ($kartu as [$label, $angka, $tautan, $ikon]): ?>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="<?= url($tautan) ?>" class="text-decoration-none"><div class="blok-angka"><div class="angka"><?= (int)$angka ?></div><div class="label"><i class="bi <?= $ikon ?>"></i> <?= e($label) ?></div></div></a>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <?php if (boleh_terbitkan()): ?>
    <div class="col-lg-7">
        <div class="admin-kartu h-100">
            <h2 class="h5"><i class="bi bi-hourglass-split"></i> Menunggu verifikasi <span class="badge bg-warning text-dark"><?= count($antrean_list) ?></span></h2>
            <?php if (!$antrean_list): ?><p class="text-muted small mb-0">Tidak ada tulisan yang menunggu.</p><?php endif; ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($antrean_list as $a): ?>
                <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                    <span><a href="<?= url('admin/berita.php?aksi=ubah&id=' . $a['id']) ?>"><?= e($a['judul']) ?></a><br><span class="small text-muted"><?= e($a['penulis'] ?? '-') ?> · <?= e(tanggal_indo($a['diperbarui'])) ?></span></span>
                    <a href="<?= url('admin/berita.php?aksi=ubah&id=' . $a['id']) ?>" class="btn btn-sm btn-outline-primary">Periksa</a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>
    <div class="col-lg-<?= boleh_terbitkan() ? '5' : '7' ?>">
        <div class="admin-kartu h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h5 mb-0">Tulisan saya</h2>
                <a href="<?= url('admin/berita.php?aksi=tambah') ?>" class="btn btn-sm btn-sorgum"><i class="bi bi-plus"></i> Tulis</a>
            </div>
            <?php if (!$tulisan_saya): ?><p class="text-muted small mb-0">Belum ada tulisan.</p><?php endif; ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($tulisan_saya as $t): ?>
                <li class="list-group-item px-0">
                    <a href="<?= url('admin/berita.php?aksi=ubah&id=' . $t['id']) ?>"><?= e($t['judul']) ?></a>
                    <span class="badge status-<?= e($t['status']) ?> ms-1"><?= e($label_status[$t['status']]) ?></span>
                    <?php if ($t['status'] === 'draf' && $t['catatan_verifikasi']): ?><div class="small text-danger"><i class="bi bi-chat-left-text"></i> Catatan verifikator: <?= e($t['catatan_verifikasi']) ?></div><?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php if (peran() === 'admin'): ?>
    <div class="col-lg-<?= boleh_terbitkan() ? '12' : '5' ?>">
        <div class="admin-kartu">
            <h2 class="h5">Langkah awal</h2>
            <ol class="small mb-0">
                <li>Ganti kata sandi di <strong>Akun Saya</strong>, lalu buat akun untuk Sekretaris Desa (Editor) dan tim pengelola (Kontributor) di <strong>Pengguna</strong>.</li>
                <li>Lengkapi alamat, kontak, dan titik tengah peta di <strong>Pengaturan Situs</strong>.</li>
                <li>Isi visi-misi dan sejarah di <strong>Halaman Statis</strong>, serta nama pejabat di <strong>Perangkat &amp; Lembaga</strong>.</li>
                <li>Ganti titik contoh di <strong>Titik Potensi</strong> dan lengkapi <strong>Data Potensi</strong> per dusun setelah survei.</li>
                <li>Sesuaikan persyaratan di <strong>Layanan Administrasi</strong> dengan ketentuan kantor desa.</li>
            </ol>
            <p class="small text-muted mb-0 mt-2">Cadangan terakhir: <?= pengaturan('cadangan_terakhir') ? e(tanggal_indo(pengaturan('cadangan_terakhir'))) . ' ' . e(jam(pengaturan('cadangan_terakhir'))) : 'belum ada' ?></p>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/_bawah.php'; ?>
