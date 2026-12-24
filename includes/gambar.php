<?php
// Unggah gambar dengan kompresi otomatis.
// Foto dari HP (3–8 MB) diperkecil ke sisi terpanjang 1600 px dan disimpan ulang sebagai JPEG
// kualitas 80, sehingga umumnya menjadi 150–400 KB. Ini penting karena lebar pita internet di desa terbatas.
// Data EXIF (termasuk lokasi GPS di foto) ikut terbuang saat disimpan ulang.

const GAMBAR_MAKS_BYTE = 8 * 1024 * 1024; // batas berkas mentah sebelum dikompres
const GAMBAR_SISI_MAKS = 1600;
const GAMBAR_KUALITAS_JPEG = 80;

// Mengembalikan jalur tersimpan (relatif ke uploads/) atau melempar RuntimeException.
function simpan_gambar(array $berkas, string $subfolder = 'umum'): string
{
    $kode = $berkas['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('Ukuran berkas melebihi batas server. Coba foto dengan resolusi lebih kecil.');
    }
    if ($kode !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah berkas (kode ' . $kode . ').');
    }
    if ($berkas['size'] > GAMBAR_MAKS_BYTE) {
        throw new RuntimeException('Ukuran gambar maksimal 8 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($berkas['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || @getimagesize($berkas['tmp_name']) === false) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
    }

    $subfolder = preg_replace('/[^a-z]/', '', $subfolder) ?: 'umum';
    $folder = ROOT . '/uploads/' . $subfolder;
    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        throw new RuntimeException('Folder uploads tidak dapat dibuat. Periksa izin folder.');
    }
    $dasar = date('Ymd') . '-' . bin2hex(random_bytes(8));

    $hasil = kompres_gambar($berkas['tmp_name'], $mime, $folder . '/' . $dasar);
    if ($hasil === null) {
        throw new RuntimeException('Gambar tidak dapat diproses. Coba simpan ulang sebagai JPG.');
    }
    return $subfolder . '/' . basename($hasil);
}

// Perkecil & simpan ulang. Mengembalikan jalur berkas hasil (dengan ekstensi) atau null.
function kompres_gambar(string $sumber, string $mime, string $tujuan_tanpa_ekstensi): ?string
{
    @ini_set('memory_limit', '256M');
    $img = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($sumber),
        'image/png' => @imagecreatefrompng($sumber),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sumber) : false,
        default => false,
    };
    if (!$img) {
        return null;
    }

    // Putar sesuai orientasi kamera HP (EXIF)
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($sumber);
        $putar = [3 => 180, 6 => -90, 8 => 90][(int)($exif['Orientation'] ?? 1)] ?? 0;
        if ($putar) {
            $diputar = imagerotate($img, $putar, 0);
            if ($diputar) {
                imagedestroy($img);
                $img = $diputar;
            }
        }
    }

    $w = imagesx($img);
    $h = imagesy($img);
    $skala = min(1, GAMBAR_SISI_MAKS / max($w, $h));
    $bw = max(1, (int)round($w * $skala));
    $bh = max(1, (int)round($h * $skala));

    // PNG/WEBP bertransparansi tetap PNG; selain itu JPEG
    $transparan = $mime !== 'image/jpeg' && punya_transparansi($img);
    $kanvas = imagecreatetruecolor($bw, $bh);
    if ($transparan) {
        imagealphablending($kanvas, false);
        imagesavealpha($kanvas, true);
        imagefill($kanvas, 0, 0, imagecolorallocatealpha($kanvas, 0, 0, 0, 127));
    } else {
        imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 255, 255, 255));
    }
    imagecopyresampled($kanvas, $img, 0, 0, 0, 0, $bw, $bh, $w, $h);
    imagedestroy($img);

    if ($transparan) {
        $tujuan = $tujuan_tanpa_ekstensi . '.png';
        $ok = imagepng($kanvas, $tujuan, 7);
    } else {
        $tujuan = $tujuan_tanpa_ekstensi . '.jpg';
        imageinterlace($kanvas, true); // progresif: tampil bertahap di jaringan lambat
        $ok = imagejpeg($kanvas, $tujuan, GAMBAR_KUALITAS_JPEG);
    }
    imagedestroy($kanvas);
    return $ok ? $tujuan : null;
}

// Periksa sampel piksel untuk kanal alfa (cukup untuk logo/ikon)
function punya_transparansi(GdImage $img): bool
{
    $w = imagesx($img);
    $h = imagesy($img);
    $langkah = max(1, (int)(max($w, $h) / 60));
    for ($x = 0; $x < $w; $x += $langkah) {
        for ($y = 0; $y < $h; $y += $langkah) {
            if (((imagecolorat($img, $x, $y) >> 24) & 0x7F) > 0) {
                return true;
            }
        }
    }
    return false;
}

function hapus_gambar(?string $jalur): void
{
    if ($jalur && !str_contains($jalur, '..')) {
        $penuh = ROOT . '/uploads/' . $jalur;
        if (is_file($penuh)) {
            unlink($penuh);
        }
    }
}

function url_gambar(?string $jalur, string $cadangan = 'assets/img/placeholder.svg'): string
{
    return $jalur ? url('uploads/' . $jalur) : url($cadangan);
}
