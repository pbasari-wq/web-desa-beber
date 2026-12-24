<?php
require dirname(__DIR__) . '/includes/init.php';
require ROOT . '/includes/crud.php';
wajib_modul('perangkat');

crud([
    'modul' => 'perangkat', 'tabel' => 'perangkat', 'judul' => 'Perangkat & Lembaga Desa', 'tunggal' => 'anggota',
    'urut' => 'FIELD(lembaga, \'pemdes\',\'bpd\',\'lpmd\',\'pkk\',\'karang_taruna\',\'bumdes\',\'kelompok_tani\',\'lainnya\'), urutan, id',
    'kolom_cari' => ['nama', 'jabatan'], 'tautan_publik' => fn($r) => url('perangkat.php'),
    'catatan' => 'Direktori pejabat Pemerintah Desa dan pengurus lembaga. Angka <em>urutan</em> kecil tampil lebih dulu.',
    'field' => [
        ['nama' => 'nama', 'label' => 'Nama lengkap', 'tipe' => 'teks', 'wajib' => true, 'maks' => 100],
        ['nama' => 'jabatan', 'label' => 'Jabatan', 'tipe' => 'teks', 'wajib' => true, 'maks' => 100, 'lebar' => 'col-md-6', 'placeholder' => 'mis. Sekretaris Desa'],
        ['nama' => 'lembaga', 'label' => 'Lembaga', 'tipe' => 'pilihan', 'opsi' => LEMBAGA_DESA, 'lebar' => 'col-md-6'],
        ['nama' => 'kontak', 'label' => 'Kontak (opsional, tampil publik)', 'tipe' => 'teks', 'maks' => 100, 'lebar' => 'col-md-6'],
        ['nama' => 'urutan', 'label' => 'Urutan', 'tipe' => 'angka', 'bawaan' => 0, 'lebar' => 'col-md-6'],
        ['nama' => 'foto', 'label' => 'Foto', 'tipe' => 'gambar', 'sisi' => true],
        ['nama' => 'tampil', 'label' => 'Tampilkan di situs', 'tipe' => 'centang', 'bawaan' => 1, 'sisi' => true],
    ],
    'daftar' => [
        ['label' => 'Nama', 'kolom' => 'nama'],
        ['label' => 'Jabatan', 'kolom' => 'jabatan'],
        ['label' => 'Lembaga', 'format' => fn($r) => e(LEMBAGA_DESA[$r['lembaga']] ?? $r['lembaga'])],
        ['label' => 'Urutan', 'kolom' => 'urutan'],
    ],
]);
