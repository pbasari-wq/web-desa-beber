<?php
require dirname(__DIR__) . '/includes/init.php';
require ROOT . '/includes/crud.php';
wajib_modul('data');

crud([
    'modul' => 'data', 'tabel' => 'data_potensi', 'judul' => 'Data Potensi', 'tunggal' => 'data',
    'urut' => 'FIELD(kelompok, \'lahan\',\'air\',\'ternak\',\'penduduk\',\'lainnya\'), COALESCE(dusun, \'\'), urutan, id', 'kolom_cari' => ['indikator', 'dusun'],
    'tautan_publik' => fn($r) => url('potensi.php'), 'per_halaman' => 50,
    'catatan' => 'Angka di sini menjadi grafik pada halaman Potensi Sorgum. <strong>Kosongkan kolom dusun</strong> untuk data tingkat desa (dipakai grafik); isi dusun untuk rincian hasil survei per dusun (tampil sebagai tabel). Satu kelompok sebaiknya memakai satuan yang sama.',
    'field' => [
        ['nama' => 'kelompok', 'label' => 'Kelompok', 'tipe' => 'pilihan', 'opsi' => KELOMPOK_DATA, 'lebar' => 'col-md-6'],
        ['nama' => 'indikator', 'label' => 'Indikator', 'tipe' => 'teks', 'wajib' => true, 'maks' => 120, 'lebar' => 'col-md-6', 'placeholder' => 'mis. Sawah tadah hujan'],
        ['nama' => 'nilai', 'label' => 'Nilai', 'tipe' => 'angka', 'wajib' => true, 'min' => 0, 'lebar' => 'col-md-4'],
        ['nama' => 'satuan', 'label' => 'Satuan', 'tipe' => 'teks', 'wajib' => true, 'maks' => 30, 'lebar' => 'col-md-4', 'placeholder' => 'Ha / unit / ekor / orang'],
        ['nama' => 'dusun', 'label' => 'Dusun (opsional)', 'tipe' => 'teks', 'maks' => 30, 'lebar' => 'col-md-4'],
        ['nama' => 'sumber', 'label' => 'Sumber data', 'tipe' => 'teks', 'maks' => 150, 'lebar' => 'col-md-6', 'placeholder' => 'mis. Survei PPM FT Unpas 2026'],
        ['nama' => 'tahun', 'label' => 'Tahun', 'tipe' => 'angka', 'lebar' => 'col-md-3'],
        ['nama' => 'urutan', 'label' => 'Urutan', 'tipe' => 'angka', 'bawaan' => 0, 'lebar' => 'col-md-3'],
    ],
    'daftar' => [
        ['label' => 'Kelompok', 'format' => fn($r) => e(KELOMPOK_DATA[$r['kelompok']] ?? $r['kelompok'])],
        ['label' => 'Indikator', 'kolom' => 'indikator'],
        ['label' => 'Nilai', 'format' => fn($r) => e(angka($r['nilai'])) . ' ' . e($r['satuan'])],
        ['label' => 'Dusun', 'format' => fn($r) => $r['dusun'] ? e($r['dusun']) : '<span class="text-muted small">tingkat desa</span>'],
        ['label' => 'Sumber', 'format' => fn($r) => e($r['sumber']) . ($r['tahun'] ? ' (' . (int)$r['tahun'] . ')' : '')],
    ],
]);
