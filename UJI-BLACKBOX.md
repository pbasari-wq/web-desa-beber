# Hasil Uji Black-Box — Prototipe Website Desa Beber

Lingkungan: PHP 8.3, MariaDB 10.11, Apache 2.4 (uji .htaccess & unggah) dan server bawaan PHP; Chromium 390 px & 1280 px.
Tanggal: 24 Desember 2026. Penguji: pengembang (uji awal). Uji keberterimaan oleh perangkat desa menyusul.

| No | Modul | Skenario | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| 1 | Login | Sandi salah | Pesan "Nama pengguna atau kata sandi salah" | Sesuai |
| 2 | Login | Sandi benar | Masuk dasbor | Sesuai |
| 3 | Login | 9× gagal dari IP yang sama | Diblokir 15 menit | Sesuai |
| 4 | Login | Akun dinonaktifkan admin | Ditolak dengan pesan | Sesuai |
| 5 | Akun | Masih sandi bawaan | Peringatan di dasbor | Sesuai |
| 6 | Akun | Ganti sandi | Berhasil, peringatan hilang | Sesuai |
| 7 | Pengguna | Admin menambah editor & kontributor | Akun tersimpan dengan peran benar | Sesuai |
| 8 | Hak akses | Kontributor membuka Agenda/Potensi/Pengaturan/Pengguna/Cadangan | 403 | Sesuai |
| 9 | Hak akses | Editor membuka Pengaturan/Cadangan | 403 | Sesuai |
| 10 | Berita | Kontributor mengajukan tulisan + foto 7,8 MB | Status "Menunggu", tidak tampil publik (404) | Sesuai |
| 11 | Berita | Kontributor menekan "terbit" langsung | Tersimpan sebagai draf, tidak tayang | Sesuai |
| 12 | Berita | Kontributor membuka tulisan orang lain / tulisan tayang | Ditolak | Sesuai |
| 13 | Berita | Editor "Kembalikan" dengan catatan | Status draf, catatan tampil di dasbor penulis | Sesuai |
| 14 | Berita | Editor "Tayangkan" | Tampil publik, verifikator tercatat | Sesuai |
| 15 | Berita | Jadwal tayang di masa depan | Belum tampil sebelum waktunya | Sesuai |
| 16 | Berita | Isi berisi `<script>`, `onerror`, `javascript:` | Dibuang oleh sanitasi | Sesuai |
| 17 | Gambar | Foto 4000×3000 px, 7,8 MB | Disimpan 1600×1200 px, ±180 KB | Sesuai |
| 18 | Gambar | Berkas PHP berekstensi .jpg | Ditolak "Format gambar harus JPG, PNG, atau WEBP" | Sesuai |
| 19 | Gambar | Melebihi batas server | Pesan ramah, bukan galat | Sesuai |
| 20 | Editor | Unggah gambar dari TinyMCE (dengan/tanpa token, tanpa login) | Berhasil / ditolak / ditolak | Sesuai |
| 21 | Agenda | Tambah; tanpa tanggal mulai | Tersimpan; pesan "Mulai wajib diisi" | Sesuai |
| 22 | Perangkat | Tambah dengan foto | Tampil di direktori per lembaga | Sesuai |
| 23 | Layanan | Tambah layanan | Tampil di akordeon layanan | Sesuai |
| 24 | Produk | Tambah (PNG transparan), hapus | Gambar tetap PNG; berkas ikut terhapus | Sesuai |
| 25 | Potensi | Tambah dengan koordinat; lintang tidak valid | Muncul di peta; pesan galat | Sesuai |
| 26 | Data potensi | Nilai desimal koma (24,5) per dusun; nilai negatif | Tersimpan, tampil di tabel dusun; ditolak | Sesuai |
| 27 | Halaman statis | Ubah Visi dan Misi | Tampil di Profil Desa | Sesuai |
| 28 | Galeri | Kontributor unggah 2 foto sekaligus | 2 foto tersimpan | Sesuai |
| 29 | Kontak | Warga mengirim pesan | Muncul di Pesan Masuk + tombol balas WhatsApp | Sesuai |
| 30 | Pengaturan | Ubah telepon | Tampil di footer | Sesuai |
| 31 | Cadangan | Buat manual, unduh, pulihkan ke database kosong | Data kembali utuh | Sesuai |
| 32 | Cadangan | Unduh dengan nama `../config.php`; editor mengunduh | 404; 403 | Sesuai |
| 33 | Cron | CLI; URL dengan token benar/salah | Cadangan dibuat; dibuat; 403 | Sesuai |
| 34 | Cadangan otomatis | Admin buka dasbor, belum ada cadangan 7 hari | Cadangan dibuat otomatis | Sesuai |
| 35 | Keamanan form | Token CSRF salah | 400 | Sesuai |
| 36 | Pencarian | Kata "sorgum", "surat" | Hasil dari berita/halaman/potensi/produk/layanan | Sesuai |
| 37 | Akses berkas (Apache) | config.php, schema.sql, includes/, backup/, CLAUDE.md, PHP di uploads/ | 403 | Sesuai |
| 38 | Tampilan | Semua halaman publik di lebar 390 px | Tanpa gulir horizontal | Sesuai |
| 39 | Tampilan | Semua halaman publik & admin | Tanpa galat PHP / galat konsol | Sesuai |
