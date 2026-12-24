<?php
require dirname(__DIR__) . '/includes/init.php';
require ROOT . '/includes/crud.php';
wajib_modul('produk');

crud([
    'modul' => 'produk', 'tabel' => 'produk', 'judul' => 'Produk Warga', 'tunggal' => 'produk',
    'urut' => 'dibuat DESC', 'slug_dari' => 'nama', 'kolom_cari' => ['nama', 'penjual'],
    'tautan_publik' => fn($r) => $r['tampil'] ? url('produk.php?slug=' . urlencode($r['slug'])) : null,
    'catatan' => 'Etalase awal produk warga. Pemesanan dilakukan langsung ke penjual lewat WhatsApp; situs tidak memproses pembayaran.',
    'field' => [
        ['nama' => 'nama', 'label' => 'Nama produk', 'tipe' => 'teks', 'wajib' => true, 'maks' => 150],
        ['nama' => 'kategori', 'label' => 'Kategori', 'tipe' => 'pilihan', 'opsi' => KATEGORI_PRODUK, 'lebar' => 'col-md-6'],
        ['nama' => 'harga', 'label' => 'Harga', 'tipe' => 'teks', 'maks' => 60, 'lebar' => 'col-md-6', 'placeholder' => 'mis. Rp25.000 / 500 g'],
        ['nama' => 'penjual', 'label' => 'Penjual / kelompok', 'tipe' => 'teks', 'maks' => 100, 'lebar' => 'col-md-6'],
        ['nama' => 'whatsapp', 'label' => 'No. WhatsApp penjual', 'tipe' => 'teks', 'maks' => 30, 'lebar' => 'col-md-6', 'placeholder' => '08xxxxxxxxxx', 'bantuan' => 'Dipakai untuk tombol "Pesan lewat WhatsApp". Pastikan penjual setuju nomornya ditampilkan.'],
        ['nama' => 'deskripsi', 'label' => 'Deskripsi', 'tipe' => 'html'],
        ['nama' => 'gambar', 'label' => 'Foto produk', 'tipe' => 'gambar', 'sisi' => true],
        ['nama' => 'tampil', 'label' => 'Tampilkan di etalase', 'tipe' => 'centang', 'bawaan' => 1, 'sisi' => true],
    ],
    'daftar' => [
        ['label' => 'Produk', 'kolom' => 'nama'],
        ['label' => 'Kategori', 'format' => fn($r) => e(KATEGORI_PRODUK[$r['kategori']] ?? $r['kategori'])],
        ['label' => 'Harga', 'kolom' => 'harga'],
        ['label' => 'Penjual', 'kolom' => 'penjual'],
        ['label' => 'Tampil', 'format' => fn($r) => $r['tampil'] ? 'Ya' : '<span class="text-muted">Tidak</span>'],
    ],
]);
