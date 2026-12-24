<?php
require __DIR__ . '/includes/init.php';

$menu_aktif = 'layanan';
$judul_halaman = 'Layanan Administrasi';
$daftar = db_semua('SELECT * FROM layanan WHERE tampil = 1 ORDER BY urutan, nama');
$buka = (string)($_GET['slug'] ?? '');

require __DIR__ . '/includes/header.php';
?>
<header class="kepala-halaman">
    <div class="container">
        <div class="garis-bulir"></div><h1>Layanan Administrasi</h1>
        <p class="mt-2 mb-0 text-muted">Persyaratan dan alur pengurusan surat di Kantor Kuwu <?= e(pengaturan('nama_desa')) ?>.
        <?php if (pengaturan('jam_layanan')): ?><br><i class="bi bi-clock"></i> Jam layanan: <?= e(pengaturan('jam_layanan')) ?><?php endif; ?></p>
    </div>
</header>
<div class="container" style="max-width:920px">
    <?php if (!$daftar): ?><p class="text-muted">Informasi layanan belum diisi.</p><?php endif; ?>
    <div class="accordion" id="daftarLayanan">
        <?php foreach ($daftar as $i => $l): $terbuka = $buka === $l['slug'] || ($buka === '' && $i === 0); ?>
        <div class="accordion-item" id="<?= e($l['slug']) ?>">
            <h2 class="accordion-header">
                <button class="accordion-button<?= $terbuka ? '' : ' collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#l<?= (int)$l['id'] ?>" aria-expanded="<?= $terbuka ? 'true' : 'false' ?>">
                    <span><strong><?= e($l['nama']) ?></strong><?php if ($l['ringkasan']): ?><br><span class="small text-muted fw-normal"><?= e($l['ringkasan']) ?></span><?php endif; ?></span>
                </button>
            </h2>
            <div id="l<?= (int)$l['id'] ?>" class="accordion-collapse collapse<?= $terbuka ? ' show' : '' ?>" data-bs-parent="#daftarLayanan">
                <div class="accordion-body">
                    <div class="info-layanan">
                        <?php if ($l['waktu']): ?><span><i class="bi bi-hourglass-split"></i> Waktu: <?= e($l['waktu']) ?></span><?php endif; ?>
                        <?php if ($l['biaya']): ?><span><i class="bi bi-cash"></i> Biaya: <?= e($l['biaya']) ?></span><?php endif; ?>
                    </div>
                    <div class="row g-4">
                        <div class="col-md-6"><h3 class="h6">Persyaratan</h3><div class="konten small"><?= bersihkan_html($l['persyaratan'] ?? '') ?></div></div>
                        <div class="col-md-6"><h3 class="h6">Alur pengurusan</h3><div class="konten small"><?= bersihkan_html($l['prosedur'] ?? '') ?></div></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <p class="small text-muted mt-3">Informasi dapat berubah. Untuk memastikan, hubungi kantor desa melalui halaman <a href="<?= url('kontak.php') ?>">Kontak</a>.</p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
