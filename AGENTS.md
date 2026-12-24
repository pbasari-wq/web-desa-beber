# CLAUDE.md — Website Profil Desa Beber

Dibaca otomatis oleh Claude Code setiap sesi (isi yang sama ada di AGENTS.md untuk Codex/Antigravity).
Perbarui file ini bila ada keputusan baru.

## Konteks
- Luaran Solusi 2 PPM Hibah FT Universitas Pasundan 2026–2027, Prodi Teknik Informatika.
  Ketua: Dr. Ayi Purbasari. Pengembangan & pengujian prototipe: Anggota 1. Visualisasi data potensi: Anggota 2.
- Judul: *Perancangan Sistem Informasi Digital dan Prototipe Website Profil Desa untuk Pemetaan Potensi
  Kawasan Eduwisata Sorgum di Desa Beber, Kecamatan Beber, Kabupaten Cirebon.*
- Posisi roadmap 2026–2030: **Tahun I** (identifikasi potensi). Jangan menambah layanan surat online,
  data kependudukan per orang, atau transaksi/pembayaran — di luar lingkup dan menyangkut data pribadi.
- Pengguna akhir: perangkat desa & Karang Taruna, sebagian besar memakai HP, **tanpa keahlian pemrograman**.
  Setiap fitur admin harus bisa dipakai lewat form biasa.
- Indikator capaian: lolos uji black-box seluruh modul + uji keberterimaan perangkat desa.
- Akan didaftarkan hak cipta program komputer: kode rapi, komentar bahasa Indonesia, commit bermakna.

## Teknologi (jangan diganti tanpa persetujuan)
- PHP 8.1+ native tanpa framework/Composer, PDO MySQL/MariaDB utf8mb4.
- Bootstrap 5.3 + Bootstrap Icons, Leaflet + OSM, Chart.js 4 (CDN jsDelivr dengan versi terkunci).
- TinyMCE 7.9.3 self-hosted di `assets/vendor/tinymce` (jangan dimodifikasi).
- Target: hosting Diskominfo Kab. Cirebon (spesifikasi belum dikonfirmasi). Hindari exec(), Node, akses root.

## Struktur
```
includes/init.php      dimuat semua halaman (config, sesi, header keamanan)
includes/db.php        db(), db_satu(), db_semua(), db_jalan(), db_nilai()
includes/helpers.php   e(), url(), pengaturan(), csrf_*, flash, slug, tanggal_indo(), bersihkan_html(), paginasi(), konstanta label
includes/gambar.php    simpan_gambar() — validasi + kompresi otomatis (1600 px, JPEG q80)
includes/auth.php      peran admin/editor/kontributor, HAK_MODUL, wajib_modul(), boleh_terbitkan()
includes/crud.php      mesin CRUD generik berbasis konfigurasi (dipakai agenda, perangkat, layanan, produk, potensi, data, halaman)
includes/cadangan.php  backup database tanpa mysqldump
admin/berita.php       alur verifikasi draf → menunggu → terbit
cron/cadangan.php      backup terjadwal (CLI atau URL+token)
database/schema.sql    skema + data awal Profil Desa 2025
```

## Aturan koding
- Query selalu prepared statement. Nama tabel/kolom hanya dari kode, tidak pernah dari input.
- Output HTML lewat `e()`; konten WYSIWYG lewat `bersihkan_html()` saat simpan DAN saat tampil.
- Semua form POST: `csrf_field()` + `csrf_check()`. Halaman admin diawali `wajib_modul('<modul>')`
  (atau `wajib_admin()`); modul baru didaftarkan di `HAK_MODUL` dan menu `admin/_atas.php`.
- Unggahan gambar hanya lewat `simpan_gambar()`.
- Variabel di `admin/_atas.php` dan `includes/header.php` berawalan `_` agar tidak menimpa variabel halaman.
- Modul daftar+form baru: buat konfigurasi `crud([...])` seperti `admin/agenda.php`, bukan kode form manual.
- SQL literal pakai kutip tunggal (kompatibel ANSI_QUOTES). Antarmuka berbahasa Indonesia, responsif 390 px.
- Indentasi 4 spasi, nama fungsi/variabel bahasa Indonesia snake_case.

## Cara uji
1. `php -l` pada file yang diubah.
2. Jalankan lokal (Laragon/XAMPP, atau `php -S localhost:8080 -t .` — catatan: server bawaan PHP mengabaikan .htaccess).
3. Uji dengan tiga peran (admin, editor, kontributor) dan di lebar HP. Perbarui `UJI-BLACKBOX.md`.

## Backlog
- [ ] Ganti data contoh (lihat README "Isi yang wajib diganti"), titik tengah peta, akun admin.
- [ ] Isi data potensi per dusun dari survei 5 dusun (Kliwon, Manis, Pon, Wage, Pahing).
- [ ] Konfirmasi spesifikasi server Diskominfo & nama domain alternatif (beber.desa.id sudah dipakai desa lain).
- [ ] sitemap.xml & robots.txt setelah domain final.
- [ ] Manual admin untuk modul pelatihan (15 peserta) dan SOP pengelolaan konten.
- [ ] Uji keberterimaan bersama perangkat desa (daring).
