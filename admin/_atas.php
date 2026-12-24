<?php
// Kepala halaman panel admin. Set $judul_admin, $menu_admin, $pakai_editor, $pakai_peta sebelum include.
$judul_admin = $judul_admin ?? 'Panel Admin';
$menu_admin = $menu_admin ?? '';
$saya = pengguna_aktif();
$_pesan_baru = boleh('pesan') ? (int)db_nilai('SELECT COUNT(*) FROM pesan WHERE dibaca = 0') : 0;
$_antrean = boleh_terbitkan() ? (int)db_nilai("SELECT COUNT(*) FROM berita WHERE status = 'menunggu'") : 0;
// [modul (hak), kunci menu, ikon, label, tautan]
$_grup_menu = [
    '' => [['', 'dasbor', 'bi-speedometer2', 'Dasbor', 'admin/']],
    'Informasi' => [
        ['berita', 'berita', 'bi-newspaper', 'Berita & Pengumuman', 'admin/berita.php'],
        ['agenda', 'agenda', 'bi-calendar-event', 'Agenda', 'admin/agenda.php'],
        ['galeri', 'galeri', 'bi-images', 'Galeri', 'admin/galeri.php'],
    ],
    'Profil & Potensi' => [
        ['halaman', 'halaman', 'bi-file-earmark-text', 'Halaman Statis', 'admin/halaman.php'],
        ['perangkat', 'perangkat', 'bi-person-badge', 'Perangkat & Lembaga', 'admin/perangkat.php'],
        ['potensi', 'potensi', 'bi-geo-alt', 'Titik Potensi', 'admin/potensi.php'],
        ['data', 'data', 'bi-bar-chart', 'Data Potensi', 'admin/data.php'],
    ],
    'Layanan' => [
        ['layanan', 'layanan', 'bi-clipboard-check', 'Layanan Administrasi', 'admin/layanan.php'],
        ['produk', 'produk', 'bi-basket', 'Produk Warga', 'admin/produk.php'],
        ['pesan', 'pesan', 'bi-envelope', 'Pesan Masuk', 'admin/pesan.php'],
    ],
    'Sistem' => [
        ['*admin', 'pengaturan', 'bi-gear', 'Pengaturan Situs', 'admin/pengaturan.php'],
        ['*admin', 'pengguna', 'bi-people', 'Pengguna', 'admin/pengguna.php'],
        ['*admin', 'cadangan', 'bi-database-down', 'Cadangan Data', 'admin/cadangan.php'],
        ['', 'akun', 'bi-person-lock', 'Akun Saya', 'admin/akun.php'],
    ],
];
?><!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
    <title><?= e($judul_admin) ?> — Admin <?= e(pengaturan('nama_desa')) ?></title>
    <link rel="icon" href="<?= url('assets/img/sorgum.svg') ?>" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <?php if (!empty($pakai_peta)): ?><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"><?php endif; ?>
    <link href="<?= url('assets/css/style.css') ?>?v=<?= VERSI_APLIKASI ?>" rel="stylesheet">
</head>
<body class="admin-body">
<div class="container-fluid">
<div class="row">
    <nav class="col-lg-2 admin-sidebar p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <a href="<?= url('admin/') ?>" class="brand text-decoration-none"><img src="<?= url('assets/img/sorgum.svg') ?>" width="28" alt=""> Admin Desa</a>
            <button class="btn btn-sm btn-outline-light d-lg-none" data-bs-toggle="collapse" data-bs-target="#menuAdmin" aria-label="Menu"><i class="bi bi-list"></i></button>
        </div>
        <div class="collapse d-lg-block" id="menuAdmin">
            <?php foreach ($_grup_menu as $_grup => $_item):
                $_item = array_filter($_item, fn($m) => $m[0] === '' || boleh($m[0]));
                if (!$_item) continue; ?>
            <?php if ($_grup): ?><div class="judul-grup"><?= e($_grup) ?></div><?php endif; ?>
            <ul class="nav flex-column gap-1">
                <?php foreach ($_item as [, $_k, $_ikon, $_label, $_tautan]): ?>
                <li><a class="nav-link<?= $menu_admin === $_k ? ' active' : '' ?>" href="<?= url($_tautan) ?>"><i class="bi <?= $_ikon ?> me-2"></i><?= e($_label) ?>
                    <?php if ($_k === 'pesan' && $_pesan_baru): ?><span class="badge bg-warning text-dark ms-1"><?= $_pesan_baru ?></span><?php endif; ?>
                    <?php if ($_k === 'berita' && $_antrean): ?><span class="badge bg-warning text-dark ms-1" title="Menunggu verifikasi"><?= $_antrean ?></span><?php endif; ?></a></li>
                <?php endforeach; ?>
            </ul>
            <?php endforeach; ?>
            <ul class="nav flex-column gap-1 mt-3">
                <li><a class="nav-link" href="<?= url() ?>" target="_blank"><i class="bi bi-box-arrow-up-right me-2"></i>Lihat situs</a></li>
                <li><a class="nav-link" href="<?= url('admin/logout.php') ?>"><i class="bi bi-door-open me-2"></i>Keluar</a></li>
            </ul>
            <p class="small mt-4 mb-0" style="color:#a99e92">Masuk sebagai<br><strong class="text-light"><?= e($saya['nama']) ?></strong><br><?= e(PERAN[$saya['peran']] ?? $saya['peran']) ?></p>
        </div>
    </nav>
    <main class="col-lg-10 p-3 p-lg-4">
        <h1 class="h3 mb-4"><?= e($judul_admin) ?></h1>
        <?= tampilkan_flash() ?>
