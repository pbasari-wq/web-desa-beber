-- Skema database Website Profil Desa Beber
-- MySQL 5.7+/MariaDB 10.3+, utf8mb4
-- Impor: buat database `desa_beber` (utf8mb4_unicode_ci) lalu impor berkas ini lewat phpMyAdmin/HeidiSQL.
--
-- Data awal kependudukan, lahan, air, dan ternak bersumber dari Profil Desa Beber Tahun 2025
-- sebagaimana dikutip dalam proposal PPM FT Unpas 2026. Item bertanda "(contoh)" atau "[...]"
-- WAJIB diganti dengan data asli hasil survei lapangan.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS pengguna (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    sandi_hash VARCHAR(255) NOT NULL,
    peran ENUM('admin','editor','kontributor') NOT NULL DEFAULT 'kontributor',
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    login_terakhir DATETIME NULL,
    dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS percobaan_login (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (ip, waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pengaturan (
    kunci VARCHAR(50) PRIMARY KEY,
    nilai TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Halaman statis: kelompok 'profil' tampil di halaman Profil Desa,
-- 'sorgum' tampil di atas halaman Potensi, 'lainnya' sebagai halaman mandiri (tautan di footer)
CREATE TABLE IF NOT EXISTS halaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    slug VARCHAR(170) NOT NULL UNIQUE,
    kelompok ENUM('profil','sorgum','lainnya') NOT NULL DEFAULT 'profil',
    isi MEDIUMTEXT,
    urutan INT NOT NULL DEFAULT 0,
    tampil TINYINT(1) NOT NULL DEFAULT 1,
    diperbarui TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Berita & pengumuman dengan alur verifikasi: draf → menunggu → terbit (atau dikembalikan ke draf)
CREATE TABLE IF NOT EXISTS berita (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jenis ENUM('berita','pengumuman') NOT NULL DEFAULT 'berita',
    judul VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    ringkasan VARCHAR(300),
    isi MEDIUMTEXT,
    gambar VARCHAR(255),
    status ENUM('draf','menunggu','terbit') NOT NULL DEFAULT 'draf',
    catatan_verifikasi VARCHAR(500),
    penulis_id INT NULL,
    diverifikasi_oleh INT NULL,
    terbit_pada DATETIME,
    dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    diperbarui TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (status, terbit_pada),
    FOREIGN KEY (penulis_id) REFERENCES pengguna(id) ON DELETE SET NULL,
    FOREIGN KEY (diverifikasi_oleh) REFERENCES pengguna(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agenda (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    mulai DATETIME NOT NULL,
    selesai DATETIME NULL,
    lokasi VARCHAR(200),
    penyelenggara VARCHAR(150),
    deskripsi MEDIUMTEXT,
    tampil TINYINT(1) NOT NULL DEFAULT 1,
    dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (mulai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS galeri (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    keterangan VARCHAR(300),
    gambar VARCHAR(255) NOT NULL,
    pengunggah_id INT NULL,
    dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pengunggah_id) REFERENCES pengguna(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Direktori perangkat desa & pengurus lembaga
CREATE TABLE IF NOT EXISTS perangkat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    jabatan VARCHAR(100) NOT NULL,
    lembaga ENUM('pemdes','bpd','lpmd','pkk','karang_taruna','bumdes','kelompok_tani','lainnya') NOT NULL DEFAULT 'pemdes',
    foto VARCHAR(255),
    kontak VARCHAR(100),
    urutan INT NOT NULL DEFAULT 0,
    tampil TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Informasi layanan administrasi
CREATE TABLE IF NOT EXISTS layanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    slug VARCHAR(170) NOT NULL UNIQUE,
    ringkasan VARCHAR(300),
    persyaratan MEDIUMTEXT,
    prosedur MEDIUMTEXT,
    waktu VARCHAR(100),
    biaya VARCHAR(100),
    urutan INT NOT NULL DEFAULT 0,
    tampil TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Titik potensi kawasan eduwisata sorgum (dipetakan di Leaflet)
CREATE TABLE IF NOT EXISTS potensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    slug VARCHAR(170) NOT NULL UNIQUE,
    kategori ENUM('lahan','olahan','eduwisata','umkm','fasilitas','sejarah','lainnya') NOT NULL DEFAULT 'lainnya',
    dusun VARCHAR(30),
    deskripsi MEDIUMTEXT,
    gambar VARCHAR(255),
    lintang DECIMAL(10,7),
    bujur DECIMAL(10,7),
    kontak VARCHAR(100),
    tampil TINYINT(1) NOT NULL DEFAULT 1,
    dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data potensi terkuantifikasi (dasar grafik di halaman Potensi)
CREATE TABLE IF NOT EXISTS data_potensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kelompok ENUM('lahan','air','ternak','penduduk','lainnya') NOT NULL,
    indikator VARCHAR(120) NOT NULL,
    nilai DECIMAL(14,4) NOT NULL DEFAULT 0,
    satuan VARCHAR(30) NOT NULL,
    dusun VARCHAR(30),
    sumber VARCHAR(150),
    tahun SMALLINT,
    urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Etalase awal produk warga
CREATE TABLE IF NOT EXISTS produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    slug VARCHAR(170) NOT NULL UNIQUE,
    kategori ENUM('olahan_sorgum','pangan','pertanian','kerajinan','jasa','lainnya') NOT NULL DEFAULT 'lainnya',
    deskripsi MEDIUMTEXT,
    harga VARCHAR(60),
    gambar VARCHAR(255),
    penjual VARCHAR(100),
    whatsapp VARCHAR(30),
    tampil TINYINT(1) NOT NULL DEFAULT 1,
    dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pesan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    kontak VARCHAR(100) NOT NULL,
    isi TEXT NOT NULL,
    dibaca TINYINT(1) NOT NULL DEFAULT 0,
    dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =================================================================
-- DATA AWAL
-- =================================================================

-- Akun bawaan: admin / GantiSandi123!  (dasbor mengingatkan sampai sandi diganti)
INSERT IGNORE INTO pengguna (username, nama, sandi_hash, peran) VALUES
('admin', 'Administrator Desa', '$2y$10$fjAMLSQKLIjjKHOflQbJUuWAnLbNwmRQwH6VZBNMI7pvuLeOItlVO', 'admin');

-- Koordinat pusat peta adalah PERKIRAAN wilayah Desa Beber; ganti dengan titik Kantor Kuwu.
INSERT IGNORE INTO pengaturan (kunci, nilai) VALUES
('nama_desa', 'Desa Beber'),
('kecamatan', 'Kecamatan Beber'),
('kabupaten', 'Kabupaten Cirebon'),
('provinsi', 'Jawa Barat'),
('slogan', 'Kawasan Eduwisata Sorgum'),
('tentang_singkat', 'Desa Beber di Kabupaten Cirebon tengah merintis kawasan eduwisata sorgum: memanfaatkan sawah tadah hujan dan lahan kering untuk tanaman pangan yang tahan kekeringan, sekaligus menjadi tempat belajar bagi sekolah dan masyarakat.'),
('alamat', 'Kantor Kuwu Desa Beber, Kecamatan Beber, Kabupaten Cirebon, Jawa Barat'),
('telepon', ''),
('email', ''),
('whatsapp', ''),
('jam_layanan', 'Senin–Jumat, 08.00–15.00 WIB'),
('stat_luas', '424,85 Ha'),
('stat_penduduk', '9.289 jiwa'),
('stat_kk', '2.428 KK'),
('stat_wilayah', '5 dusun · 12 RW · 41 RT'),
('peta_lintang', '-6.8300000'),
('peta_bujur', '108.5050000'),
('peta_zoom', '14'),
('cadangan_terakhir', '');

INSERT IGNORE INTO halaman (judul, slug, kelompok, isi, urutan) VALUES
('Sejarah Desa', 'sejarah-desa', 'profil',
 '<p>Nama <strong>Beber</strong> berasal dari kata <em>ngabebera</em> yang bermakna pembaharuan. Desa ini juga memiliki situs makam <strong>Syekh Jagasara</strong> dan <strong>Syekh Jagasari</strong> di Parungpung yang menjadi bagian dari sejarah dan identitas desa.</p><p>[Lengkapi dengan kisah asal-usul desa dari tokoh masyarakat.]</p>', 1),
('Visi dan Misi', 'visi-dan-misi', 'profil',
 '<p><strong>Visi:</strong> [isi visi Pemerintah Desa Beber]</p><p><strong>Misi:</strong></p><ol><li>[misi 1]</li><li>[misi 2]</li><li>[misi 3]</li></ol>', 2),
('Kondisi Geografis', 'kondisi-geografis', 'profil',
 '<p>Desa Beber memiliki luas wilayah <strong>424,8474 Ha</strong> pada ketinggian 77 mdpl, dengan suhu rata-rata harian 23&nbsp;°C. Curah hujan tercatat 22&nbsp;mm dengan hanya 4 bulan hujan per tahun.</p><table><tbody><tr><th>Utara</th><td>Desa Kondangsari dan Desa Patapan</td></tr><tr><th>Selatan</th><td>Desa Halimpu</td></tr><tr><th>Barat</th><td>Desa Cipinang</td></tr><tr><th>Timur</th><td>Desa Durajaya dan Desa Cikancas</td></tr></tbody></table><p>Desa ini berbatasan langsung dengan Kabupaten Kuningan. Wilayahnya terbagi atas lima blok/dusun, yaitu <strong>Kliwon, Manis, Pon, Wage, dan Pahing</strong>, mencakup 12 RW dan 41 RT. Jarak ke ibu kota kecamatan 2&nbsp;km dan ke ibu kota kabupaten 25&nbsp;km.</p><p>Penggunaan lahan antara lain 248 Ha sawah (122 Ha di antaranya sawah tadah hujan), 5,1 Ha tegal/ladang, 30,3 Ha tanah kas desa, dan 14 Ha tanah pengangonan.</p><p><em>Sumber: Profil Desa Beber Tahun 2025.</em></p>', 3),
('Kependudukan', 'kependudukan', 'profil',
 '<p>Penduduk Desa Beber berjumlah <strong>9.289 jiwa</strong> dalam <strong>2.428 kepala keluarga</strong>. Sebanyak 1.600 orang bekerja sebagai petani dan 1.530 orang sebagai buruh tani.</p><table><thead><tr><th>Pendidikan terakhir</th><th>Jumlah</th></tr></thead><tbody><tr><td>Sekolah Dasar</td><td>1.800</td></tr><tr><td>SLTP</td><td>300</td></tr><tr><td>SLTA</td><td>650</td></tr><tr><td>Diploma (D1–D3)</td><td>25</td></tr><tr><td>Sarjana (S1–S3)</td><td>30</td></tr></tbody></table><p><em>Sumber: Profil Desa Beber Tahun 2025.</em></p>', 4),
('Sarana dan Kelembagaan', 'sarana-dan-kelembagaan', 'profil',
 '<p>Desa memiliki kantor desa serta ruang BPD, LPMD, PKK, dan Karang Taruna, dengan jaringan listrik PLN. Sarana ibadah terdiri atas 6 masjid dan 40 musala. Sumber air warga meliputi 341 sumur gali, 15 mata air, dan 5 sumur resapan.</p><p><em>Sumber: Profil Desa Beber Tahun 2025.</em></p>', 5),
('Mengapa Sorgum di Desa Beber?', 'mengapa-sorgum', 'sorgum',
 '<p>Desa Beber beriklim kering: hanya sekitar 4 bulan hujan dalam setahun, dan 122 Ha sawah tadah hujan menganggur pada musim kemarau. <strong>Sorgum</strong> adalah serealia yang toleran kekeringan, mampu tumbuh di lahan marginal, dan hemat air, sehingga lahan tersebut dapat dimanfaatkan tanpa menggeser pola tanam padi.</p><p>Hampir seluruh bagian tanaman sorgum bisa dimanfaatkan. Bijinya untuk pangan, sementara batang dan daunnya menjadi pakan bagi lebih dari 3.000 ekor domba, kambing, kerbau, dan sapi milik warga.</p><p>Desa Beber adalah <strong>Desa Binaan Fakultas Teknik Universitas Pasundan</strong> dengan sorgum sebagai tema pengembangan 2026–2030. Tahap saat ini adalah identifikasi potensi dan pemetaan, sebagai dasar perencanaan kawasan eduwisata sorgum.</p>', 1),
('Tentang Situs Ini', 'tentang-situs', 'lainnya',
 '<p>Situs ini dikelola oleh Tim Pengelola Konten Digital Desa Beber dari unsur perangkat desa dan Karang Taruna. Setiap berita diverifikasi oleh Sekretaris Desa sebelum ditayangkan.</p><p>Prototipe situs dikembangkan dalam Program Pengabdian kepada Masyarakat Fakultas Teknik Universitas Pasundan tahun 2026–2027.</p>', 1);

INSERT IGNORE INTO berita (jenis, judul, slug, ringkasan, isi, status, terbit_pada) VALUES
('pengumuman', 'Website Desa Beber Memasuki Tahap Uji Coba', 'website-desa-beber-memasuki-tahap-uji-coba',
 'Situs resmi Desa Beber sedang diuji coba. Isi dan tampilan akan terus dilengkapi.',
 '<p>Pemerintah Desa Beber bersama Fakultas Teknik Universitas Pasundan sedang menguji coba situs desa ini. Selama masa uji coba, sebagian isi masih berupa contoh dan akan dilengkapi secara bertahap oleh tim pengelola konten desa.</p><p>Masukan dari warga dapat disampaikan melalui halaman Kontak.</p>',
 'terbit', NOW());

INSERT IGNORE INTO agenda (judul, slug, mulai, lokasi, penyelenggara, deskripsi) VALUES
('Pelatihan Tata Kelola Konten Digital Desa (contoh)', 'pelatihan-tata-kelola-konten-digital-desa-contoh', '2027-03-15 08:30:00', 'Balai Desa Beber', 'Pemerintah Desa Beber & FT Unpas',
 '<p>Pelatihan sehari penuh bagi perangkat desa dan pengurus lembaga: menyunting halaman, menayangkan berita, mengelola galeri, menulis berita desa, dan memotret produk dengan telepon pintar.</p><p><em>Tanggal pada contoh ini perlu disesuaikan.</em></p>');

INSERT IGNORE INTO perangkat (nama, jabatan, lembaga, urutan) VALUES
('[Nama Kuwu]', 'Kuwu (Kepala Desa)', 'pemdes', 1),
('[Nama Sekretaris Desa]', 'Sekretaris Desa', 'pemdes', 2),
('[Nama]', 'Kaur Keuangan', 'pemdes', 3),
('[Nama]', 'Kaur Umum dan Perencanaan', 'pemdes', 4),
('[Nama]', 'Kasi Pemerintahan', 'pemdes', 5),
('[Nama]', 'Kasi Kesejahteraan & Pelayanan', 'pemdes', 6),
('[Nama Ketua BPD]', 'Ketua BPD', 'bpd', 10),
('[Nama Ketua LPMD]', 'Ketua LPMD', 'lpmd', 20),
('[Nama Ketua TP PKK]', 'Ketua TP PKK', 'pkk', 30),
('[Nama Ketua Karang Taruna]', 'Ketua Karang Taruna', 'karang_taruna', 40),
('[Nama Direktur BUMDes]', 'Direktur BUMDes', 'bumdes', 50);

INSERT IGNORE INTO layanan (nama, slug, ringkasan, persyaratan, prosedur, waktu, biaya, urutan) VALUES
('Surat Keterangan Domisili (contoh)', 'surat-keterangan-domisili-contoh', 'Keterangan tempat tinggal warga untuk keperluan administrasi.',
 '<ul><li>Surat pengantar RT/RW</li><li>Fotokopi KTP</li><li>Fotokopi Kartu Keluarga</li></ul><p><em>[Sesuaikan dengan ketentuan Desa Beber]</em></p>',
 '<ol><li>Minta surat pengantar ke RT/RW.</li><li>Datang ke Kantor Kuwu membawa persyaratan.</li><li>Petugas memeriksa berkas dan menerbitkan surat.</li></ol>', '[1 hari kerja]', '[konfirmasi ke kantor desa]', 1),
('Surat Keterangan Tidak Mampu (contoh)', 'surat-keterangan-tidak-mampu-contoh', 'Untuk keperluan keringanan biaya sekolah, kesehatan, dan bantuan sosial.',
 '<ul><li>Surat pengantar RT/RW</li><li>Fotokopi KTP dan Kartu Keluarga</li><li>Keterangan keperluan</li></ul><p><em>[Sesuaikan dengan ketentuan Desa Beber]</em></p>',
 '<ol><li>Minta surat pengantar ke RT/RW.</li><li>Ajukan di Kantor Kuwu.</li><li>Verifikasi oleh petugas, lalu surat diterbitkan.</li></ol>', '[1 hari kerja]', '[konfirmasi ke kantor desa]', 2),
('Surat Keterangan Usaha (contoh)', 'surat-keterangan-usaha-contoh', 'Keterangan kepemilikan usaha warga, misalnya untuk pengajuan kredit atau izin.',
 '<ul><li>Surat pengantar RT/RW</li><li>Fotokopi KTP dan Kartu Keluarga</li><li>Foto tempat usaha</li></ul><p><em>[Sesuaikan dengan ketentuan Desa Beber]</em></p>',
 '<ol><li>Siapkan persyaratan.</li><li>Ajukan di Kantor Kuwu.</li><li>Petugas dapat melakukan pengecekan lokasi usaha.</li></ol>', '[1–2 hari kerja]', '[konfirmasi ke kantor desa]', 3);

INSERT IGNORE INTO potensi (nama, slug, kategori, dusun, deskripsi, lintang, bujur) VALUES
('Lahan Sawah Tadah Hujan (contoh)', 'lahan-sawah-tadah-hujan-contoh', 'lahan', '[dusun]', '<p>[Luas lahan, pemilik/kelompok tani, ketersediaan air saat kemarau, kesiapan ditanami sorgum.]</p>', -6.8285000, 108.5030000),
('Rumah Olahan Sorgum (contoh)', 'rumah-olahan-sorgum-contoh', 'olahan', '[dusun]', '<p>[Produk olahan, pengelola, dan kontak.]</p>', -6.8310000, 108.5075000),
('Titik Kunjungan Eduwisata (contoh)', 'titik-kunjungan-eduwisata-contoh', 'eduwisata', '[dusun]', '<p>[Paket kunjungan belajar, kapasitas, fasilitas.]</p>', -6.8270000, 108.5080000),
('Situs Makam Syekh Jagasara dan Syekh Jagasari', 'situs-makam-syekh-jagasara-dan-syekh-jagasari', 'sejarah', 'Parungpung', '<p>Situs makam di Parungpung yang menjadi bagian dari sejarah dan narasi kawasan Desa Beber.</p><p>[Lengkapi keterangan dan koordinat lokasi.]</p>', NULL, NULL);

INSERT IGNORE INTO data_potensi (kelompok, indikator, nilai, satuan, sumber, tahun, urutan) VALUES
('lahan', 'Sawah tadah hujan', 122, 'Ha', 'Profil Desa Beber 2025', 2025, 1),
('lahan', 'Tanah kas desa', 30.3, 'Ha', 'Profil Desa Beber 2025', 2025, 2),
('lahan', 'Tanah pengangonan', 14, 'Ha', 'Profil Desa Beber 2025', 2025, 3),
('lahan', 'Tegal/ladang', 5.1, 'Ha', 'Profil Desa Beber 2025', 2025, 4),
('air', 'Sumur gali', 341, 'unit', 'Profil Desa Beber 2025', 2025, 1),
('air', 'Mata air', 15, 'unit', 'Profil Desa Beber 2025', 2025, 2),
('air', 'Sumur resapan', 5, 'unit', 'Profil Desa Beber 2025', 2025, 3),
('ternak', 'Domba', 3100, 'ekor', 'Profil Desa Beber 2025', 2025, 1),
('ternak', 'Kambing', 170, 'ekor', 'Profil Desa Beber 2025', 2025, 2),
('ternak', 'Kerbau', 26, 'ekor', 'Profil Desa Beber 2025', 2025, 3),
('ternak', 'Sapi', 15, 'ekor', 'Profil Desa Beber 2025', 2025, 4),
('penduduk', 'Petani', 1600, 'orang', 'Profil Desa Beber 2025', 2025, 1),
('penduduk', 'Buruh tani', 1530, 'orang', 'Profil Desa Beber 2025', 2025, 2);

INSERT IGNORE INTO produk (nama, slug, kategori, deskripsi, harga, penjual) VALUES
('Tepung Sorgum (contoh)', 'tepung-sorgum-contoh', 'olahan_sorgum', '<p>[Deskripsi produk, berat kemasan, cara pemesanan.]</p>', '[harga]', '[nama penjual/kelompok]'),
('Beras Sorgum (contoh)', 'beras-sorgum-contoh', 'olahan_sorgum', '<p>[Deskripsi produk, berat kemasan, cara pemesanan.]</p>', '[harga]', '[nama penjual/kelompok]');
