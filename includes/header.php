<?php
// Kepala halaman publik. Set $judul_halaman, $menu_aktif, $deskripsi_meta, $pakai_peta, $pakai_grafik sebelum include.
$judul_halaman = $judul_halaman ?? '';
$menu_aktif = $menu_aktif ?? '';
$nama_desa = pengaturan('nama_desa', 'Desa Beber');
$deskripsi_meta = $deskripsi_meta ?? pengaturan('tentang_singkat');
$gambar_meta = $gambar_meta ?? url('assets/img/sorgum.svg');
// [kunci, label, tautan, anak[]]
$menu = [
    ['beranda', 'Beranda', '', []],
    ['profil', 'Profil', '', [['Profil Desa', 'profil.php'], ['Perangkat & Lembaga', 'perangkat.php']]],
    ['potensi', 'Potensi Sorgum', 'potensi.php', []],
    ['informasi', 'Informasi', '', [['Berita', 'berita.php'], ['Pengumuman', 'berita.php?jenis=pengumuman'], ['Agenda Kegiatan', 'agenda.php'], ['Galeri', 'galeri.php']]],
    ['layanan', 'Layanan', 'layanan.php', []],
    ['produk', 'Produk Warga', 'produk.php', []],
    ['kontak', 'Kontak', 'kontak.php', []],
];
?><!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($judul_halaman ? $judul_halaman . ' — ' : '') . $nama_desa) ?></title>
    <meta name="description" content="<?= e(potong($deskripsi_meta, 155)) ?>">
    <meta property="og:title" content="<?= e($judul_halaman ?: $nama_desa) ?>">
    <meta property="og:description" content="<?= e(potong($deskripsi_meta, 155)) ?>">
    <meta property="og:image" content="<?= e($gambar_meta) ?>">
    <meta name="theme-color" content="#8a2e1c">
    <link rel="icon" href="<?= url('assets/img/sorgum.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <?php if (!empty($pakai_peta)): ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
    <?php endif; ?>
    <link href="<?= url('assets/css/style.css') ?>?v=<?= VERSI_APLIKASI ?>" rel="stylesheet">
</head>
<body>
<a class="visually-hidden-focusable" href="#isi">Lewati ke isi</a>
<nav class="navbar navbar-expand-xl navbar-desa sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url() ?>">
            <img src="<?= url('assets/img/sorgum.svg') ?>" alt="" width="36" height="36">
            <span>
                <span class="brand-nama"><?= e($nama_desa) ?></span>
                <span class="brand-sub"><?= e(pengaturan('slogan')) ?></span>
            </span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama" aria-controls="menuUtama" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav ms-auto align-items-xl-center">
                <?php foreach ($menu as [$_kunci, $_label, $_tautan, $_anak]): ?>
                <?php if ($_anak): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle<?= $menu_aktif === $_kunci ? ' active' : '' ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><?= e($_label) ?></a>
                    <ul class="dropdown-menu">
                        <?php foreach ($_anak as [$_l, $_t]): ?><li><a class="dropdown-item" href="<?= url($_t) ?>"><?= e($_l) ?></a></li><?php endforeach; ?>
                    </ul>
                </li>
                <?php else: ?>
                <li class="nav-item"><a class="nav-link<?= $menu_aktif === $_kunci ? ' active' : '' ?>" href="<?= url($_tautan) ?>"<?= $menu_aktif === $_kunci ? ' aria-current="page"' : '' ?>><?= e($_label) ?></a></li>
                <?php endif; ?>
                <?php endforeach; ?>
                <li class="nav-item ms-xl-2">
                    <form class="d-flex cari-nav" action="<?= url('cari.php') ?>" method="get" role="search">
                        <input class="form-control form-control-sm" type="search" name="q" placeholder="Cari…" aria-label="Cari di situs" minlength="3" value="<?= e($_GET['q'] ?? '') ?>">
                        <button class="btn btn-sm btn-sorgum ms-1" aria-label="Cari"><i class="bi bi-search"></i></button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
<main id="isi">
