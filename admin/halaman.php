<?php
require dirname(__DIR__) . '/includes/init.php';
require ROOT . '/includes/crud.php';
wajib_modul('halaman');

$kelompok = ['profil' => 'Bagian Profil Desa', 'sorgum' => 'Profil Sorgum (halaman Potensi)', 'lainnya' => 'Halaman mandiri (tautan di footer)'];
crud([
    'modul' => 'halaman', 'tabel' => 'halaman', 'judul' => 'Halaman Statis', 'tunggal' => 'halaman',
    'urut' => 'FIELD(kelompok, \'profil\',\'sorgum\',\'lainnya\'), urutan, id', 'slug_dari' => 'judul', 'kolom_cari' => ['judul'],
    'tautan_publik' => fn($r) => !$r['tampil'] ? null : ($r['kelompok'] === 'profil' ? url('profil.php#' . $r['slug']) : ($r['kelompok'] === 'sorgum' ? url('potensi.php') : url('halaman.php?slug=' . urlencode($r['slug'])))),
    'catatan' => 'Sejarah, visi-misi, kondisi geografis, dan halaman lain yang jarang berubah.',
    'field' => [
        ['nama' => 'judul', 'label' => 'Judul', 'tipe' => 'teks', 'wajib' => true, 'maks' => 150],
        ['nama' => 'isi', 'label' => 'Isi', 'tipe' => 'html'],
        ['nama' => 'kelompok', 'label' => 'Ditampilkan di', 'tipe' => 'pilihan', 'opsi' => $kelompok, 'sisi' => true],
        ['nama' => 'urutan', 'label' => 'Urutan', 'tipe' => 'angka', 'bawaan' => 0, 'sisi' => true],
        ['nama' => 'tampil', 'label' => 'Tampilkan di situs', 'tipe' => 'centang', 'bawaan' => 1, 'sisi' => true],
    ],
    'daftar' => [
        ['label' => 'Judul', 'kolom' => 'judul'],
        ['label' => 'Ditampilkan di', 'format' => fn($r) => e($kelompok[$r['kelompok']] ?? $r['kelompok'])],
        ['label' => 'Urutan', 'kolom' => 'urutan'],
        ['label' => 'Diperbarui', 'format' => fn($r) => e(tanggal_indo($r['diperbarui']))],
    ],
]);
