<?php
// Fungsi bantu umum.

// Escape teks untuk HTML
function e(mixed $teks): string
{
    return htmlspecialchars((string)$teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// URL absolut dari jalur relatif terhadap root situs
function url(string $jalur = ''): string
{
    global $CONFIG;
    return rtrim($CONFIG['base_url'], '/') . '/' . ltrim($jalur, '/');
}

function alihkan(string $jalur): never
{
    header('Location: ' . url($jalur));
    exit;
}

function tidak_ditemukan(string $judul = 'Halaman tidak ditemukan', string $kembali = ''): never
{
    global $CONFIG;
    http_response_code(404);
    $judul_halaman = $judul;
    require ROOT . '/includes/header.php';
    echo '<div class="container py-5"><h1 class="h2">' . e($judul) . '</h1><p class="text-muted">Konten yang Anda cari tidak ada atau sudah dihapus.</p>'
        . '<a class="btn btn-outline-sorgum" href="' . e(url($kembali)) . '">Kembali</a></div>';
    require ROOT . '/includes/footer.php';
    exit;
}

// Ambil nilai pengaturan situs (di-cache per permintaan)
function pengaturan(string $kunci, string $bawaan = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db_semua('SELECT kunci, nilai FROM pengaturan') as $b) {
            $cache[$b['kunci']] = (string)$b['nilai'];
        }
    }
    return $cache[$kunci] ?? $bawaan;
}

function simpan_pengaturan(string $kunci, string $nilai): void
{
    db_jalan('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)', [$kunci, $nilai]);
}

// ---------- Pesan sekali tampil (flash) ----------
function flash(string $jenis, string $pesan): void
{
    $_SESSION['flash'][] = ['jenis' => $jenis, 'pesan' => $pesan];
}

function tampilkan_flash(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $kelas = ['sukses' => 'success', 'galat' => 'danger', 'peringatan' => 'warning'][$f['jenis']] ?? 'info';
        $html .= '<div class="alert alert-' . $kelas . ' alert-dismissible fade show">' . e($f['pesan'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $token = (string)($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        exit('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

// ---------- Teks ----------
function buat_slug(string $teks): string
{
    $teks = strtolower(trim($teks));
    $teks = preg_replace('/[^a-z0-9]+/', '-', $teks);
    return substr(trim($teks, '-'), 0, 150) ?: 'item';
}

// Slug unik di tabel tertentu (tabel dari kode, bukan input pengguna)
function slug_unik(string $tabel, string $teks, int $kecuali_id = 0): string
{
    $dasar = buat_slug($teks);
    $slug = $dasar;
    $n = 2;
    while (db_satu("SELECT id FROM `$tabel` WHERE slug = ? AND id <> ?", [$slug, $kecuali_id])) {
        $slug = $dasar . '-' . $n++;
    }
    return $slug;
}

function potong(string $teks, int $panjang = 160): string
{
    $teks = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($teks), ENT_QUOTES, 'UTF-8')));
    return mb_strlen($teks) > $panjang ? mb_substr($teks, 0, $panjang) . '…' : $teks;
}

const NAMA_BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

function tanggal_indo(?string $waktu, bool $dengan_hari = false): string
{
    if (!$waktu) {
        return '';
    }
    $t = strtotime($waktu);
    $s = date('j', $t) . ' ' . NAMA_BULAN[(int)date('n', $t)] . ' ' . date('Y', $t);
    return $dengan_hari ? NAMA_HARI[(int)date('w', $t)] . ', ' . $s : $s;
}

function jam(?string $waktu): string
{
    return $waktu ? date('H.i', strtotime($waktu)) : '';
}

function angka(float|int|string|null $n, int $desimal = 0): string
{
    $n = (float)$n;
    if ($desimal === 0 && floor($n) != $n) {
        $desimal = 2;
    }
    return rtrim(rtrim(number_format($n, $desimal, ',', '.'), '0'), ',') ?: '0';
}

// Nomor WhatsApp → tautan wa.me (08xx menjadi 628xx)
function tautan_wa(?string $nomor, string $pesan = ''): string
{
    $n = preg_replace('/\D/', '', (string)$nomor);
    if ($n === '') {
        return '';
    }
    if (str_starts_with($n, '0')) {
        $n = '62' . substr($n, 1);
    }
    return 'https://wa.me/' . $n . ($pesan !== '' ? '?text=' . rawurlencode($pesan) : '');
}

// ---------- Label pilihan ----------
const KATEGORI_POTENSI = [
    'lahan' => 'Lahan Sorgum', 'olahan' => 'Olahan Sorgum', 'eduwisata' => 'Eduwisata',
    'umkm' => 'UMKM', 'fasilitas' => 'Fasilitas', 'sejarah' => 'Situs & Sejarah', 'lainnya' => 'Lainnya',
];
const LEMBAGA_DESA = [
    'pemdes' => 'Pemerintah Desa', 'bpd' => 'BPD', 'lpmd' => 'LPMD', 'pkk' => 'TP PKK',
    'karang_taruna' => 'Karang Taruna', 'bumdes' => 'BUMDes', 'kelompok_tani' => 'Kelompok Tani', 'lainnya' => 'Lembaga Lainnya',
];
const KELOMPOK_DATA = [
    'lahan' => 'Lahan berpotensi sorgum', 'air' => 'Sumber air', 'ternak' => 'Populasi ternak',
    'penduduk' => 'Kependudukan & mata pencaharian', 'lainnya' => 'Lainnya',
];
const KATEGORI_PRODUK = [
    'olahan_sorgum' => 'Olahan Sorgum', 'pangan' => 'Pangan & Kuliner', 'pertanian' => 'Hasil Pertanian',
    'kerajinan' => 'Kerajinan', 'jasa' => 'Jasa', 'lainnya' => 'Lainnya',
];

function label_kategori(string $k): string
{
    return KATEGORI_POTENSI[$k] ?? $k;
}

// ---------- Sanitasi HTML dari editor WYSIWYG ----------
// Hanya mengizinkan tag & atribut aman; membuang script, event handler, dan URL javascript:.
function bersihkan_html(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }
    $izin = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [],
        'a' => ['href', 'title', 'target'], 'img' => ['src', 'alt', 'width', 'height'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'figure' => [], 'figcaption' => [], 'span' => [], 'hr' => [],
    ];
    $dok = new DOMDocument();
    libxml_use_internal_errors(true);
    $dok->loadHTML('<?xml encoding="utf-8"?><div id="akar">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $akar = $dok->getElementById('akar') ?? $dok->documentElement;

    $bersihkan = function (DOMNode $simpul) use (&$bersihkan, $izin) {
        foreach (iterator_to_array($simpul->childNodes) as $anak) {
            if ($anak instanceof DOMElement) {
                $tag = strtolower($anak->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'svg', 'math', 'template'], true)) {
                    $simpul->removeChild($anak);
                    continue;
                }
                if (!isset($izin[$tag])) {
                    // Tag tak dikenal: buang tagnya, pertahankan isinya
                    $bersihkan($anak);
                    while ($anak->firstChild) {
                        $simpul->insertBefore($anak->firstChild, $anak);
                    }
                    $simpul->removeChild($anak);
                    continue;
                }
                foreach (iterator_to_array($anak->attributes) as $atr) {
                    $nama = strtolower($atr->name);
                    $nilai = trim($atr->value);
                    $boleh = in_array($nama, $izin[$tag], true);
                    if ($boleh && in_array($nama, ['href', 'src'], true) && !preg_match('#^(https?://|/(?!/)|uploads/|mailto:|tel:|\#)#i', $nilai)) {
                        $boleh = false;
                    }
                    if (!$boleh) {
                        $anak->removeAttribute($atr->name);
                    }
                }
                if ($tag === 'img' && !$anak->hasAttribute('src')) {
                    $simpul->removeChild($anak);
                    continue;
                }
                if ($tag === 'img') {
                    $anak->setAttribute('loading', 'lazy');
                }
                if ($tag === 'a' && $anak->getAttribute('target') === '_blank') {
                    $anak->setAttribute('rel', 'noopener noreferrer');
                }
                $bersihkan($anak);
            } elseif ($anak instanceof DOMComment) {
                $simpul->removeChild($anak);
            }
        }
    };
    $bersihkan($akar);

    $hasil = '';
    foreach ($akar->childNodes as $anak) {
        $hasil .= $dok->saveHTML($anak);
    }
    return $hasil;
}

// Navigasi halaman (dipakai publik & admin)
function paginasi(int $hal, int $jumlah, callable $tautan): string
{
    if ($jumlah <= 1) {
        return '';
    }
    $h = '<nav class="mt-4" aria-label="Halaman"><ul class="pagination flex-wrap">';
    for ($i = 1; $i <= $jumlah; $i++) {
        $h .= '<li class="page-item' . ($i === $hal ? ' active' : '') . '"><a class="page-link" href="' . e($tautan($i)) . '">' . $i . '</a></li>';
    }
    return $h . '</ul></nav>';
}
