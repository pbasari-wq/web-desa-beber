<?php
require dirname(__DIR__) . '/includes/init.php';
require ROOT . '/includes/crud.php';
wajib_modul('agenda');

crud([
    'modul' => 'agenda', 'tabel' => 'agenda', 'judul' => 'Agenda Kegiatan', 'tunggal' => 'agenda',
    'urut' => 'mulai DESC', 'slug_dari' => 'judul', 'kolom_cari' => ['judul', 'lokasi'],
    'tautan_publik' => fn($r) => $r['tampil'] ? url('agenda.php?slug=' . urlencode($r['slug'])) : null,
    'field' => [
        ['nama' => 'judul', 'label' => 'Nama kegiatan', 'tipe' => 'teks', 'wajib' => true, 'maks' => 200],
        ['nama' => 'lokasi', 'label' => 'Lokasi', 'tipe' => 'teks', 'maks' => 200, 'lebar' => 'col-md-6', 'placeholder' => 'mis. Balai Desa Beber'],
        ['nama' => 'penyelenggara', 'label' => 'Penyelenggara', 'tipe' => 'teks', 'maks' => 150, 'lebar' => 'col-md-6'],
        ['nama' => 'deskripsi', 'label' => 'Keterangan', 'tipe' => 'html'],
        ['nama' => 'mulai', 'label' => 'Mulai', 'tipe' => 'tanggal_waktu', 'wajib' => true, 'sisi' => true],
        ['nama' => 'selesai', 'label' => 'Selesai', 'tipe' => 'tanggal_waktu', 'sisi' => true, 'bantuan' => 'Boleh dikosongkan.'],
        ['nama' => 'tampil', 'label' => 'Tampilkan di situs', 'tipe' => 'centang', 'bawaan' => 1, 'sisi' => true],
    ],
    'daftar' => [
        ['label' => 'Kegiatan', 'kolom' => 'judul'],
        ['label' => 'Waktu', 'format' => fn($r) => e(tanggal_indo($r['mulai'])) . ' <span class="text-muted">' . e(jam($r['mulai'])) . '</span>'],
        ['label' => 'Lokasi', 'kolom' => 'lokasi'],
        ['label' => 'Tampil', 'format' => fn($r) => $r['tampil'] ? 'Ya' : '<span class="text-muted">Tidak</span>'],
    ],
]);
