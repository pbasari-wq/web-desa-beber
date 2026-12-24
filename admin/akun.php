<?php
require dirname(__DIR__) . '/includes/init.php';
wajib_login();

$menu_admin = 'akun';
$judul_admin = 'Akun Saya';
$saya = pengguna_aktif();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['perintah'] ?? '') === 'nama') {
        $nama = trim(mb_substr((string)($_POST['nama'] ?? ''), 0, 100));
        if ($nama !== '') {
            db_jalan('UPDATE pengguna SET nama = ? WHERE id = ?', [$nama, $saya['id']]);
            $_SESSION['pengguna']['nama'] = $nama;
            flash('sukses', 'Nama diperbarui.');
        }
    } else {
        $hash = (string)db_nilai('SELECT sandi_hash FROM pengguna WHERE id = ?', [$saya['id']]);
        $baru = (string)($_POST['sandi_baru'] ?? '');
        if (!password_verify((string)($_POST['sandi_lama'] ?? ''), $hash)) {
            flash('galat', 'Kata sandi lama salah.');
        } elseif (strlen($baru) < 10) {
            flash('galat', 'Kata sandi baru minimal 10 karakter.');
        } elseif ($baru === 'GantiSandi123!') {
            flash('galat', 'Jangan memakai kata sandi bawaan.');
        } elseif ($baru !== ($_POST['sandi_ulang'] ?? '')) {
            flash('galat', 'Konfirmasi kata sandi tidak sama.');
        } else {
            db_jalan('UPDATE pengguna SET sandi_hash = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $saya['id']]);
            session_regenerate_id(true);
            flash('sukses', 'Kata sandi berhasil diganti.');
        }
    }
    alihkan('admin/akun.php');
}

require __DIR__ . '/_atas.php';
?>
<div class="row g-4" style="max-width:900px">
    <div class="col-md-6">
        <form method="post" class="admin-kartu h-100">
            <?= csrf_field() ?><input type="hidden" name="perintah" value="sandi">
            <h2 class="h5">Ganti kata sandi</h2>
            <div class="mb-2"><label class="form-label" for="sl">Kata sandi lama</label><input id="sl" type="password" name="sandi_lama" class="form-control" required autocomplete="current-password"></div>
            <div class="mb-2"><label class="form-label" for="sb">Kata sandi baru (min. 10 karakter)</label><input id="sb" type="password" name="sandi_baru" class="form-control" required minlength="10" autocomplete="new-password"></div>
            <div class="mb-3"><label class="form-label" for="su">Ulangi kata sandi baru</label><input id="su" type="password" name="sandi_ulang" class="form-control" required minlength="10" autocomplete="new-password"></div>
            <button class="btn btn-sorgum">Simpan</button>
        </form>
    </div>
    <div class="col-md-6">
        <form method="post" class="admin-kartu h-100">
            <?= csrf_field() ?><input type="hidden" name="perintah" value="nama">
            <h2 class="h5">Profil</h2>
            <p class="small text-muted">Nama pengguna: <strong><?= e($saya['username']) ?></strong> · Peran: <?= e(PERAN[$saya['peran']]) ?></p>
            <div class="mb-3"><label class="form-label" for="nm">Nama tampilan (muncul sebagai penulis berita)</label><input id="nm" name="nama" class="form-control" required maxlength="100" value="<?= e($saya['nama']) ?>"></div>
            <button class="btn btn-outline-sorgum">Simpan nama</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/_bawah.php'; ?>
