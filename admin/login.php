<?php
require dirname(__DIR__) . '/includes/init.php';

if (pengguna_aktif()) {
    alihkan('admin/');
}

$galat = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim((string)($_POST['username'] ?? ''));
    try {
        if (coba_login($username, (string)($_POST['sandi'] ?? ''))) {
            alihkan('admin/');
        }
        $galat = 'Nama pengguna atau kata sandi salah.';
    } catch (RuntimeException $ex) {
        $galat = $ex->getMessage();
    }
}
?><!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Masuk — Admin <?= e(pengaturan('nama_desa')) ?></title>
    <link rel="icon" href="<?= url('assets/img/sorgum.svg') ?>" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,700&family=Plus+Jakarta+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>?v=<?= VERSI_APLIKASI ?>" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <form method="post" class="admin-kartu shadow-sm" style="width:100%;max-width:380px">
        <div class="text-center mb-3">
            <img src="<?= url('assets/img/sorgum.svg') ?>" width="56" alt="">
            <h1 class="h4 mt-2 mb-0">Panel Pengelola</h1>
            <p class="text-muted small"><?= e(pengaturan('nama_desa')) ?></p>
        </div>
        <?= tampilkan_flash() ?>
        <?php if ($galat): ?><div class="alert alert-danger py-2"><?= e($galat) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label" for="u">Nama pengguna</label><input id="u" name="username" class="form-control" required autofocus autocomplete="username" autocapitalize="none" value="<?= e($username) ?>"></div>
        <div class="mb-3"><label class="form-label" for="s">Kata sandi</label><input id="s" type="password" name="sandi" class="form-control" required autocomplete="current-password"></div>
        <button class="btn btn-sorgum w-100">Masuk</button>
        <p class="text-center mt-3 mb-0"><a href="<?= url() ?>" class="small">← Kembali ke situs</a></p>
    </form>
</body>
</html>
