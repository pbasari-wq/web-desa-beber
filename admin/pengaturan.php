<?php
require dirname(__DIR__) . '/includes/init.php';
wajib_admin();

$menu_admin = 'pengaturan';
$judul_admin = 'Pengaturan Situs';
$grup = [
    'Identitas desa' => [
        'nama_desa' => ['Nama desa', 'text'], 'slogan' => ['Slogan', 'text'],
        'kecamatan' => ['Kecamatan', 'text'], 'kabupaten' => ['Kabupaten', 'text'], 'provinsi' => ['Provinsi', 'text'],
        'tentang_singkat' => ['Deskripsi singkat (beranda & mesin pencari)', 'textarea'],
    ],
    'Kontak' => [
        'alamat' => ['Alamat kantor desa', 'textarea'], 'jam_layanan' => ['Jam layanan', 'text'],
        'telepon' => ['Telepon', 'text'], 'email' => ['E-mail', 'email'], 'whatsapp' => ['WhatsApp desa (08xx…)', 'text'],
    ],
    'Angka sekilas di beranda' => [
        'stat_luas' => ['Luas wilayah', 'text'], 'stat_penduduk' => ['Jumlah penduduk', 'text'],
        'stat_kk' => ['Jumlah KK', 'text'], 'stat_wilayah' => ['Pembagian wilayah', 'text'],
    ],
    'Peta' => [
        'peta_lintang' => ['Titik tengah peta — lintang', 'text'], 'peta_bujur' => ['Titik tengah peta — bujur', 'text'],
        'peta_zoom' => ['Zoom awal (10–18)', 'number'],
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($grup as $kolom) {
        foreach ($kolom as $k => $_) {
            simpan_pengaturan($k, mb_substr(trim((string)($_POST[$k] ?? '')), 0, 1000));
        }
    }
    flash('sukses', 'Pengaturan disimpan.');
    alihkan('admin/pengaturan.php');
}

require __DIR__ . '/_atas.php';
?>
<form method="post" style="max-width:860px">
    <?= csrf_field() ?>
    <?php foreach ($grup as $judul => $kolom): ?>
    <div class="admin-kartu mb-3">
        <h2 class="h6 mb-3"><?= e($judul) ?></h2>
        <div class="row g-3">
            <?php foreach ($kolom as $k => [$label, $tipe]): ?>
            <div class="<?= $tipe === 'textarea' ? 'col-12' : 'col-md-6' ?>">
                <label class="form-label" for="<?= $k ?>"><?= e($label) ?></label>
                <?php if ($tipe === 'textarea'): ?>
                <textarea id="<?= $k ?>" name="<?= $k ?>" class="form-control" rows="2"><?= e(pengaturan($k)) ?></textarea>
                <?php else: ?>
                <input id="<?= $k ?>" type="<?= $tipe ?>" name="<?= $k ?>" class="form-control" value="<?= e(pengaturan($k)) ?>">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if ($judul === 'Peta'): ?><p class="form-text mb-0">Ambil koordinat dari Google Maps: tekan lama/klik kanan lokasi Kantor Kuwu, lalu salin angka yang muncul (lintang, bujur).</p><?php endif; ?>
    </div>
    <?php endforeach; ?>
    <button class="btn btn-sorgum"><i class="bi bi-save"></i> Simpan pengaturan</button>
</form>
<?php require __DIR__ . '/_bawah.php'; ?>
