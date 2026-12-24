<?php
// Manajemen pengguna berjenjang (khusus admin).
require dirname(__DIR__) . '/includes/init.php';
wajib_admin();

$menu_admin = 'pengguna';
$judul_admin = 'Pengguna';
$saya = pengguna_aktif();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $perintah = $_POST['perintah'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $peran_baru = array_key_exists($_POST['peran'] ?? '', PERAN) ? $_POST['peran'] : 'kontributor';

    if ($perintah === 'tambah') {
        $u = strtolower(trim((string)($_POST['username'] ?? '')));
        $nama = trim(mb_substr((string)($_POST['nama'] ?? ''), 0, 100));
        $sandi = (string)($_POST['sandi'] ?? '');
        if (!preg_match('/^[a-z0-9_.]{3,50}$/', $u) || $nama === '' || strlen($sandi) < 10) {
            flash('galat', 'Nama pengguna 3–50 huruf kecil/angka, nama wajib diisi, kata sandi minimal 10 karakter.');
        } elseif (db_satu('SELECT id FROM pengguna WHERE username = ?', [$u])) {
            flash('galat', 'Nama pengguna sudah dipakai.');
        } else {
            db_jalan('INSERT INTO pengguna (username, nama, sandi_hash, peran) VALUES (?,?,?,?)', [$u, $nama, password_hash($sandi, PASSWORD_DEFAULT), $peran_baru]);
            flash('sukses', 'Akun ' . $u . ' ditambahkan sebagai ' . PERAN[$peran_baru] . '. Sampaikan kata sandinya secara langsung, lalu minta pengguna menggantinya.');
        }
    } elseif ($id === $saya['id']) {
        flash('galat', 'Untuk akun sendiri, gunakan menu Akun Saya.');
    } elseif ($perintah === 'ubah') {
        db_jalan('UPDATE pengguna SET peran = ?, aktif = ? WHERE id = ?', [$peran_baru, !empty($_POST['aktif']) ? 1 : 0, $id]);
        flash('sukses', 'Akun diperbarui.');
    } elseif ($perintah === 'reset') {
        $sandi = (string)($_POST['sandi'] ?? '');
        if (strlen($sandi) < 10) {
            flash('galat', 'Kata sandi baru minimal 10 karakter.');
        } else {
            db_jalan('UPDATE pengguna SET sandi_hash = ? WHERE id = ?', [password_hash($sandi, PASSWORD_DEFAULT), $id]);
            flash('sukses', 'Kata sandi diatur ulang.');
        }
    } elseif ($perintah === 'hapus') {
        db_jalan('DELETE FROM pengguna WHERE id = ?', [$id]);
        flash('sukses', 'Akun dihapus. Tulisan miliknya tetap ada.');
    }
    alihkan('admin/pengguna.php');
}

$semua = db_semua('SELECT id, username, nama, peran, aktif, login_terakhir FROM pengguna ORDER BY FIELD(peran, \'admin\', \'editor\', \'kontributor\'), nama');
require __DIR__ . '/_atas.php';
?>
<div class="admin-kartu mb-3 small">
    <strong>Peran:</strong>
    <span class="ms-2"><strong>Admin</strong> — semua modul, pengaturan, pengguna, cadangan.</span>
    <span class="ms-2"><strong>Editor/Verifikator</strong> — semua konten dan berhak menayangkan (mis. Sekretaris Desa).</span>
    <span class="ms-2"><strong>Kontributor</strong> — menulis berita &amp; mengunggah foto; tulisan diverifikasi dulu (mis. Karang Taruna).</span>
</div>
<div class="admin-kartu table-responsive mb-4">
    <table class="table align-middle mb-0">
        <thead><tr><th>Pengguna</th><th>Peran</th><th>Status</th><th>Login terakhir</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($semua as $u): $diri = (int)$u['id'] === $saya['id']; ?>
        <tr>
            <td><strong><?= e($u['nama']) ?></strong><br><span class="small text-muted"><?= e($u['username']) ?></span></td>
            <td colspan="2">
                <?php if ($diri): ?><?= e(PERAN[$u['peran']]) ?> <span class="badge bg-secondary">Anda</span>
                <?php else: ?>
                <form method="post" class="d-flex gap-2 align-items-center flex-wrap">
                    <?= csrf_field() ?><input type="hidden" name="perintah" value="ubah"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                    <select name="peran" class="form-select form-select-sm" style="width:auto" aria-label="Peran">
                        <?php foreach (PERAN as $k => $l): ?><option value="<?= $k ?>"<?= $u['peran'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                    </select>
                    <div class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" name="aktif" value="1" id="a<?= (int)$u['id'] ?>"<?= $u['aktif'] ? ' checked' : '' ?>><label class="form-check-label small" for="a<?= (int)$u['id'] ?>">Aktif</label></div>
                    <button class="btn btn-sm btn-outline-primary">Simpan</button>
                </form>
                <?php endif; ?>
            </td>
            <td class="small"><?= $u['login_terakhir'] ? e(tanggal_indo($u['login_terakhir'])) . ' ' . e(jam($u['login_terakhir'])) : '<span class="text-muted">belum pernah</span>' ?></td>
            <td class="text-end text-nowrap">
                <?php if (!$diri): ?>
                <form method="post" class="d-inline-flex gap-1" onsubmit="return this.sandi.value.length >= 10 || (alert('Minimal 10 karakter'), false)">
                    <?= csrf_field() ?><input type="hidden" name="perintah" value="reset"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                    <input type="password" name="sandi" class="form-control form-control-sm" placeholder="sandi baru" style="width:120px" autocomplete="new-password" aria-label="Kata sandi baru">
                    <button class="btn btn-sm btn-outline-secondary" title="Atur ulang sandi"><i class="bi bi-key"></i></button>
                </form>
                <form method="post" class="d-inline" onsubmit="return confirm('Hapus akun ini?')">
                    <?= csrf_field() ?><input type="hidden" name="perintah" value="hapus"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<form method="post" class="admin-kartu row g-2" style="max-width:900px">
    <?= csrf_field() ?><input type="hidden" name="perintah" value="tambah">
    <h2 class="h6">Tambah pengguna</h2>
    <div class="col-md-3"><input name="username" class="form-control" placeholder="nama pengguna" required pattern="[a-z0-9_.]{3,50}" autocapitalize="none" aria-label="Nama pengguna"></div>
    <div class="col-md-3"><input name="nama" class="form-control" placeholder="nama lengkap" required aria-label="Nama lengkap"></div>
    <div class="col-md-2"><input type="password" name="sandi" class="form-control" placeholder="sandi (min. 10)" required minlength="10" autocomplete="new-password" aria-label="Kata sandi"></div>
    <div class="col-md-2"><select name="peran" class="form-select" aria-label="Peran"><?php foreach (PERAN as $k => $l): ?><option value="<?= $k ?>"<?= $k === 'kontributor' ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><button class="btn btn-sorgum w-100">Tambah</button></div>
</form>
<?php require __DIR__ . '/_bawah.php'; ?>
