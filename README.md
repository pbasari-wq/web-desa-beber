# Website Profil Desa Beber

Prototipe website profil desa yang dinamis untuk pemetaan potensi kawasan eduwisata sorgum di
Desa Beber, Kecamatan Beber, Kabupaten Cirebon. Dibuat sebagai luaran Solusi 2 PPM Hibah Fakultas Teknik
Universitas Pasundan 2026–2027.

## Modul (sesuai Solusi 2 proposal)

| Modul di proposal | Halaman publik | Panel admin |
|---|---|---|
| Manajemen halaman statis | `profil.php`, `halaman.php` | Halaman Statis |
| Berita dan pengumuman | `berita.php` (tab Berita/Pengumuman), pita pengumuman di beranda | Berita & Pengumuman (alur verifikasi, jadwal tayang) |
| Agenda kegiatan | `agenda.php` | Agenda |
| Galeri foto | `galeri.php` | Galeri (unggah banyak foto sekaligus) |
| Direktori perangkat & lembaga desa | `perangkat.php` | Perangkat & Lembaga |
| Informasi layanan administrasi | `layanan.php` | Layanan Administrasi |
| Peta potensi & profil sorgum | `potensi.php` (profil sorgum, grafik data, peta Leaflet) | Titik Potensi, Data Potensi |
| Etalase awal produk warga | `produk.php` (tombol pesan via WhatsApp) | Produk Warga |
| Manajemen pengguna berjenjang | — | Pengguna (Admin / Editor-Verifikator / Kontributor) |
| Pencarian konten | `cari.php` (kotak cari di menu) | pencarian di tiap daftar |
| Responsif | semua halaman (diuji pada lebar 390 px) | sidebar lipat di HP |
| Kompresi otomatis unggahan gambar | — | semua unggahan: sisi terpanjang 1600 px, JPEG q80, EXIF dibuang |
| Pencadangan basis data terjadwal | — | Cadangan Data + `cron/cadangan.php` |

Ditambah: formulir kontak dan pesan masuk, pengaturan situs, unggah gambar langsung dari editor.

### Alur verifikasi berita (sesuai prosedur pengelolaan konten di proposal)

```
Kontributor (Karang Taruna) menulis → [Ajukan verifikasi] → status "Menunggu"
Editor (Sekretaris Desa) memeriksa  → [Tayangkan]          → tampil di situs (bisa dijadwalkan)
                                    → [Kembalikan + catatan] → kembali ke penulis sebagai draf
```

## Menjalankan di laptop (Laragon / XAMPP)

1. Salin folder `web-desa-beber` ke `C:\laragon\www\` (atau `C:\xampp\htdocs\`).
2. Buat database `desa_beber` (collation `utf8mb4_unicode_ci`) lalu impor `database/schema.sql`.
3. Salin `config.example.php` menjadi `config.php`, isi user/sandi database dan `base_url`.
4. Buka `http://localhost/web-desa-beber/`.
5. Panel pengelola: `http://localhost/web-desa-beber/admin/` — **admin / GantiSandi123!**
   (dasbor terus mengingatkan sampai sandi diganti).

Syarat: PHP 8.1+ dengan ekstensi `pdo_mysql`, `gd`, `fileinfo`, `dom`, `mbstring`, `zlib` (opsional `exif`
untuk memutar foto HP); MySQL 5.7+ / MariaDB 10.3+. Tanpa Composer, Node, atau framework.

## Deploy ke server Diskominfo Kab. Cirebon

1. Unggah semua berkas kecuali `config.php` lokal, folder `uploads/*` dan `backup/*` dari laptop.
2. Buat database di server dan impor `database/schema.sql`.
3. Buat `config.php` baru: kredensial server, `base_url` = domain `.desa.id`, **`debug` = false**.
4. Pastikan folder `uploads/` dan `backup/` dapat ditulis oleh web server.
5. Aktifkan HTTPS.
6. Batas unggah: `.htaccess` sudah meminta 10 MB. Jika server memakai PHP-FPM, atur `upload_max_filesize = 10M`
   dan `post_max_size = 64M` lewat cPanel/php.ini. Foto tetap disimpan kecil karena dikompres.
7. **Server non-Apache (Nginx):** aturan `.htaccess` tidak berlaku. Terjemahkan menjadi blokir akses ke
   `includes/`, `database/`, `backup/`, `config.php`, `*.md`, dan larangan eksekusi PHP di `uploads/`.
   Perlindungan ini sudah diuji di Apache 2.4.

### Cadangan terjadwal

- Otomatis setiap 7 hari saat admin membuka dasbor (tanpa perlu cron).
- Lebih andal dengan cron server, mis. setiap Minggu 02.00:
  `0 2 * * 0  php /path/ke/situs/cron/cadangan.php`
- Hanya ada cron berbasis URL? Isi `cron_token` (≥ 24 karakter acak) di `config.php`, lalu panggil
  `https://domain/cron/cadangan.php?token=...`.
- Disimpan 10 berkas terakhir di `backup/` (diblokir dari akses web). Pulihkan dengan impor `.sql.gz` lewat phpMyAdmin.
- Foto di `uploads/` tidak termasuk; salin berkala lewat pengelola berkas hosting.

## Isi yang wajib diganti sebelum diserahkan

Data dari *Profil Desa Beber 2025* (luas, batas, dusun, penduduk, lahan, air, ternak) sudah terisi.
Yang masih contoh, ditandai `(contoh)` atau `[...]`:
- Titik tengah peta (masih perkiraan) dan koordinat titik potensi.
- Visi-misi, sejarah lengkap, nama perangkat & pengurus lembaga.
- Persyaratan, waktu, dan biaya layanan administrasi.
- Produk warga dan agenda contoh.

## Keamanan

PDO prepared statement di semua query; `password_hash`; token CSRF di semua form; batas 8 percobaan login
per 15 menit per IP; sesi berakhir setelah 2 jam diam; sanitasi HTML editor (whitelist tag/atribut);
validasi MIME dan pemrosesan ulang semua gambar; eksekusi skrip diblokir di `uploads/`; header
`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`.

## Melanjutkan dengan Claude Code / Codex / Antigravity

`CLAUDE.md` (sama isinya dengan `AGENTS.md`) memuat konteks proyek, aturan koding, dan backlog.
Modul baru berbentuk daftar+form cukup ditulis sebagai konfigurasi `crud([...])` — lihat `admin/agenda.php`.

## Komponen pihak ketiga

Bootstrap 5.3 & Bootstrap Icons (MIT), Leaflet 1.9 (BSD-2), Chart.js 4.4 (MIT), peta © OpenStreetMap (ODbL),
TinyMCE 7.9.3 (GPLv2+, lokal di `assets/vendor/tinymce`), bahasa TinyMCE dari tinymce-i18n.
Untuk pencatatan hak cipta program komputer, ajukan kode buatan tim (semua kecuali `assets/vendor/`)
dan cantumkan komponen di atas sebagai pustaka pihak ketiga.
