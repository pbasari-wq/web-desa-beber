<?php
require dirname(__DIR__) . '/includes/init.php';
wajib_modul('pesan');

$menu_admin = 'pesan';
$judul_admin = 'Pesan Masuk';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['perintah'] ?? '') === 'hapus') {
        db_jalan('DELETE FROM pesan WHERE id = ?', [$id]);
        flash('sukses', 'Pesan dihapus.');
    } else {
        db_jalan('UPDATE pesan SET dibaca = 1 WHERE id = ?', [$id]);
    }
    alihkan('admin/pesan.php');
}

$daftar = db_semua('SELECT * FROM pesan ORDER BY dibaca, dibuat DESC LIMIT 200');
require __DIR__ . '/_atas.php';
?>
<?php foreach ($daftar as $m): $wa = preg_match('/^[\d\s+\-()]{8,}$/', $m['kontak']) ? tautan_wa($m['kontak']) : ''; ?>
<div class="admin-kartu mb-2<?= $m['dibaca'] ? '' : ' border-warning' ?>">
    <div class="d-flex justify-content-between flex-wrap gap-2">
        <div><strong><?= e($m['nama']) ?></strong> · <span class="text-muted"><?= e($m['kontak']) ?></span>
            <?php if (!$m['dibaca']): ?><span class="badge bg-warning text-dark">baru</span><?php endif; ?>
            <div class="small text-muted"><?= e(tanggal_indo($m['dibuat'], true)) ?>, <?= e(jam($m['dibuat'])) ?></div></div>
        <div class="d-flex gap-1">
            <?php if ($wa): ?><a class="btn btn-sm btn-outline-success" target="_blank" rel="noopener" href="<?= e($wa) ?>"><i class="bi bi-whatsapp"></i> Balas</a><?php endif; ?>
            <?php if (!$m['dibaca']): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn btn-sm btn-outline-secondary">Tandai dibaca</button></form>
            <?php endif; ?>
            <form method="post" onsubmit="return confirm('Hapus pesan ini?')"><?= csrf_field() ?><input type="hidden" name="perintah" value="hapus"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button></form>
        </div>
    </div>
    <p class="mb-0 mt-2" style="white-space:pre-line"><?= e($m['isi']) ?></p>
</div>
<?php endforeach; ?>
<?php if (!$daftar): ?><p class="text-muted">Belum ada pesan.</p><?php endif; ?>
<?php require __DIR__ . '/_bawah.php'; ?>
