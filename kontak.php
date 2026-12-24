<?php
require __DIR__ . '/includes/init.php';

$menu_aktif = 'kontak';
$judul_halaman = 'Kontak';
$pakai_peta = true;
$galat = [];
$isian = ['nama' => '', 'kontak' => '', 'isi' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    // Jebakan bot sederhana: kolom tersembunyi harus kosong
    if (!empty($_POST['situs'])) {
        alihkan('kontak.php');
    }
    foreach ($isian as $k => $_) {
        $isian[$k] = trim((string)($_POST[$k] ?? ''));
    }
    if ($isian['nama'] === '' || mb_strlen($isian['nama']) > 100) $galat[] = 'Nama wajib diisi (maks. 100 karakter).';
    if ($isian['kontak'] === '' || mb_strlen($isian['kontak']) > 100) $galat[] = 'Nomor HP atau e-mail wajib diisi.';
    if (mb_strlen($isian['isi']) < 10 || mb_strlen($isian['isi']) > 2000) $galat[] = 'Pesan minimal 10 dan maksimal 2000 karakter.';
    $terkirim = array_filter($_SESSION['pesan_terkirim'] ?? [], fn($t) => $t > time() - 600);
    if (count($terkirim) >= 3) $galat[] = 'Anda sudah mengirim beberapa pesan. Coba lagi nanti.';

    if (!$galat) {
        db_jalan('INSERT INTO pesan (nama, kontak, isi) VALUES (?, ?, ?)', [$isian['nama'], $isian['kontak'], $isian['isi']]);
        $terkirim[] = time();
        $_SESSION['pesan_terkirim'] = $terkirim;
        flash('sukses', 'Terima kasih, pesan Anda sudah kami terima.');
        alihkan('kontak.php');
    }
}

$lat = (float)pengaturan('peta_lintang', '-6.83');
$lng = (float)pengaturan('peta_bujur', '108.505');
require __DIR__ . '/includes/header.php';
?>
<header class="kepala-halaman">
    <div class="container"><div class="garis-bulir"></div><h1>Hubungi Kami</h1></div>
</header>
<div class="container">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-5">
            <h2 class="h4">Kantor <?= e(pengaturan('nama_desa')) ?></h2>
            <p><i class="bi bi-geo-alt"></i> <?= e(pengaturan('alamat')) ?></p>
            <?php if (pengaturan('jam_layanan')): ?><p><i class="bi bi-clock"></i> <?= e(pengaturan('jam_layanan')) ?></p><?php endif; ?>
            <?php if (pengaturan('telepon')): ?><p><i class="bi bi-telephone"></i> <?= e(pengaturan('telepon')) ?></p><?php endif; ?>
            <?php if (pengaturan('email')): ?><p><i class="bi bi-envelope"></i> <a href="mailto:<?= e(pengaturan('email')) ?>"><?= e(pengaturan('email')) ?></a></p><?php endif; ?>
            <?php if ($wa = tautan_wa(pengaturan('whatsapp'))): ?>
            <a class="btn btn-success mb-3" target="_blank" rel="noopener" href="<?= e($wa) ?>"><i class="bi bi-whatsapp"></i> WhatsApp</a>
            <?php endif; ?>
            <div id="peta" style="height:260px"></div>
            <p class="mt-3 text-muted small">Ingin berkunjung ke kawasan eduwisata sorgum bersama sekolah atau rombongan? Kirim pesan dengan perkiraan tanggal dan jumlah peserta.</p>
        </div>
        <div class="col-lg-7">
            <?= tampilkan_flash() ?>
            <?php if ($galat): ?><div class="alert alert-danger"><?= implode('<br>', array_map('e', $galat)) ?></div><?php endif; ?>
            <form method="post" class="admin-kartu">
                <?= csrf_field() ?>
                <div class="d-none" aria-hidden="true"><input type="text" name="situs" tabindex="-1" autocomplete="off"></div>
                <div class="mb-3"><label class="form-label" for="nama">Nama</label><input id="nama" name="nama" class="form-control" required maxlength="100" value="<?= e($isian['nama']) ?>"></div>
                <div class="mb-3"><label class="form-label" for="kontak">No. HP / e-mail</label><input id="kontak" name="kontak" class="form-control" required maxlength="100" value="<?= e($isian['kontak']) ?>"></div>
                <div class="mb-3"><label class="form-label" for="isi">Pesan</label><textarea id="isi" name="isi" rows="5" class="form-control" required minlength="10" maxlength="2000"><?= e($isian['isi']) ?></textarea></div>
                <button class="btn btn-sorgum">Kirim pesan</button>
            </form>
        </div>
    </div>
</div>
<?php
$skrip_tambahan = "<script>(function(){if(!window.L)return;var p=L.map('peta',{scrollWheelZoom:false}).setView([$lat,$lng],15);"
    . "L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap'}).addTo(p);"
    . "L.marker([$lat,$lng]).addTo(p);})();</script>";
require __DIR__ . '/includes/footer.php';
