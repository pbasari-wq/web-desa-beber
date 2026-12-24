<?php
require dirname(__DIR__) . '/includes/init.php';
require ROOT . '/includes/crud.php';
wajib_modul('potensi');

crud([
    'modul' => 'potensi', 'tabel' => 'potensi', 'judul' => 'Titik Potensi', 'tunggal' => 'titik potensi',
    'urut' => 'kategori, nama', 'slug_dari' => 'nama', 'kolom_cari' => ['nama', 'dusun'],
    'tautan_publik' => fn($r) => $r['tampil'] ? url('potensi.php?slug=' . urlencode($r['slug'])) : null,
    'catatan' => 'Titik yang memiliki koordinat akan muncul di peta halaman Potensi Sorgum.',
    'field' => [
        ['nama' => 'nama', 'label' => 'Nama tempat/potensi', 'tipe' => 'teks', 'wajib' => true, 'maks' => 150],
        ['nama' => 'kategori', 'label' => 'Kategori', 'tipe' => 'pilihan', 'opsi' => KATEGORI_POTENSI, 'lebar' => 'col-md-4'],
        ['nama' => 'dusun', 'label' => 'Dusun/blok', 'tipe' => 'teks', 'maks' => 30, 'lebar' => 'col-md-4', 'placeholder' => 'Kliwon/Manis/Pon/Wage/Pahing'],
        ['nama' => 'kontak', 'label' => 'Kontak pengelola', 'tipe' => 'teks', 'maks' => 100, 'lebar' => 'col-md-4'],
        ['nama' => 'deskripsi', 'label' => 'Deskripsi', 'tipe' => 'html'],
        ['label' => 'Lokasi', 'tipe' => 'peta', 'sisi' => true],
        ['nama' => 'gambar', 'label' => 'Foto', 'tipe' => 'gambar', 'sisi' => true],
        ['nama' => 'tampil', 'label' => 'Tampilkan di situs', 'tipe' => 'centang', 'bawaan' => 1, 'sisi' => true],
    ],
    'daftar' => [
        ['label' => 'Nama', 'kolom' => 'nama'],
        ['label' => 'Kategori', 'format' => fn($r) => '<span class="lencana ' . e($r['kategori']) . '">' . e(label_kategori($r['kategori'])) . '</span>'],
        ['label' => 'Dusun', 'kolom' => 'dusun'],
        ['label' => 'Peta', 'format' => fn($r) => $r['lintang'] !== null ? '<i class="bi bi-check-circle text-success"></i>' : '<span class="text-muted small">belum</span>'],
        ['label' => 'Tampil', 'format' => fn($r) => $r['tampil'] ? 'Ya' : '<span class="text-muted">Tidak</span>'],
    ],
]);
