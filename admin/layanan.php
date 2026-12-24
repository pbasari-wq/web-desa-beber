<?php
require dirname(__DIR__) . '/includes/init.php';
require ROOT . '/includes/crud.php';
wajib_modul('layanan');

crud([
    'modul' => 'layanan', 'tabel' => 'layanan', 'judul' => 'Layanan Administrasi', 'tunggal' => 'layanan',
    'urut' => 'urutan, nama', 'slug_dari' => 'nama', 'kolom_cari' => ['nama', 'ringkasan'],
    'tautan_publik' => fn($r) => $r['tampil'] ? url('layanan.php?slug=' . urlencode($r['slug']) . '#' . $r['slug']) : null,
    'field' => [
        ['nama' => 'nama', 'label' => 'Nama layanan', 'tipe' => 'teks', 'wajib' => true, 'maks' => 150, 'placeholder' => 'mis. Surat Keterangan Domisili'],
        ['nama' => 'ringkasan', 'label' => 'Kegunaan singkat', 'tipe' => 'teks_panjang', 'maks' => 300, 'baris' => 2],
        ['nama' => 'persyaratan', 'label' => 'Persyaratan', 'tipe' => 'html'],
        ['nama' => 'prosedur', 'label' => 'Alur pengurusan', 'tipe' => 'html'],
        ['nama' => 'waktu', 'label' => 'Lama proses', 'tipe' => 'teks', 'maks' => 100, 'sisi' => true, 'placeholder' => 'mis. 1 hari kerja'],
        ['nama' => 'biaya', 'label' => 'Biaya', 'tipe' => 'teks', 'maks' => 100, 'sisi' => true, 'placeholder' => 'mis. Gratis'],
        ['nama' => 'urutan', 'label' => 'Urutan', 'tipe' => 'angka', 'bawaan' => 0, 'sisi' => true],
        ['nama' => 'tampil', 'label' => 'Tampilkan di situs', 'tipe' => 'centang', 'bawaan' => 1, 'sisi' => true],
    ],
    'daftar' => [
        ['label' => 'Layanan', 'kolom' => 'nama'],
        ['label' => 'Lama proses', 'kolom' => 'waktu'],
        ['label' => 'Biaya', 'kolom' => 'biaya'],
        ['label' => 'Tampil', 'format' => fn($r) => $r['tampil'] ? 'Ya' : '<span class="text-muted">Tidak</span>'],
    ],
]);
