<?php
// Mesin CRUD generik untuk panel admin.
// Setiap modul (agenda, perangkat, layanan, produk, dll.) cukup mendeskripsikan kolomnya
// dalam sebuah array konfigurasi; form, validasi, daftar, pencarian, dan hapus ditangani di sini.
// Lihat admin/agenda.php sebagai contoh paling sederhana.
//
// Tipe field: teks, email, url, teks_panjang, html (WYSIWYG), pilihan, angka, tanggal,
//             tanggal_waktu, centang, gambar, peta (kolom lintang & bujur).

function crud(array $c): void
{
    $c += ['urut' => 'id DESC', 'slug_dari' => null, 'folder' => $c['modul'], 'kolom_cari' => [], 'tautan_publik' => null,
        'catatan' => '', 'per_halaman' => 25, 'tunggal' => 'data'];
    $tabel = $c['tabel'];
    $aksi = (string)($_GET['aksi'] ?? 'daftar');
    $id = (int)($_GET['id'] ?? 0);
    $galat = [];
    $isian = null;

    // ---------- Proses POST ----------
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();

        if (($_POST['perintah'] ?? '') === 'hapus') {
            $baris = db_satu("SELECT * FROM `$tabel` WHERE id = ?", [(int)($_POST['id'] ?? 0)]);
            if ($baris) {
                db_jalan("DELETE FROM `$tabel` WHERE id = ?", [$baris['id']]);
                foreach ($c['field'] as $f) {
                    if ($f['tipe'] === 'gambar') {
                        hapus_gambar($baris[$f['nama']] ?? null);
                    }
                }
                flash('sukses', ucfirst($c['tunggal']) . ' dihapus.');
            }
            alihkan('admin/' . $c['modul'] . '.php');
        }

        $lama = $id ? db_satu("SELECT * FROM `$tabel` WHERE id = ?", [$id]) : null;
        if ($id && !$lama) {
            alihkan('admin/' . $c['modul'] . '.php');
        }
        [$data, $galat] = crud_baca_isian($c, $lama);

        if (!$galat) {
            if ($c['slug_dari']) {
                $data['slug'] = slug_unik($tabel, (string)$data[$c['slug_dari']], $id);
            }
            $kolom = array_keys($data);
            if ($lama) {
                $set = implode(', ', array_map(fn($k) => "`$k` = ?", $kolom));
                db_jalan("UPDATE `$tabel` SET $set WHERE id = ?", [...array_values($data), $id]);
                flash('sukses', ucfirst($c['tunggal']) . ' diperbarui.');
            } else {
                $daftar_kolom = implode(', ', array_map(fn($k) => "`$k`", $kolom));
                $tanda = implode(', ', array_fill(0, count($kolom), '?'));
                db_jalan("INSERT INTO `$tabel` ($daftar_kolom) VALUES ($tanda)", array_values($data));
                flash('sukses', ucfirst($c['tunggal']) . ' ditambahkan.');
            }
            alihkan('admin/' . $c['modul'] . '.php');
        }
        $aksi = $id ? 'ubah' : 'tambah';
        $isian = array_merge($lama ?? [], $data);
    }

    // ---------- Tampilan ----------
    $menu_admin = $c['modul'];
    if ($aksi === 'tambah' || $aksi === 'ubah') {
        if ($isian === null) {
            if ($aksi === 'ubah') {
                $isian = db_satu("SELECT * FROM `$tabel` WHERE id = ?", [$id]);
                if (!$isian) {
                    alihkan('admin/' . $c['modul'] . '.php');
                }
            } else {
                $isian = [];
                foreach ($c['field'] as $f) {
                    if ($f['tipe'] === 'peta') {
                        $isian['lintang'] = $isian['bujur'] = null;
                    } else {
                        $isian[$f['nama']] = $f['bawaan'] ?? null;
                    }
                }
            }
        }
        $judul_admin = ($aksi === 'ubah' ? 'Ubah ' : 'Tambah ') . $c['tunggal'];
        $tipe_ada = array_column($c['field'], 'tipe');
        $pakai_editor = in_array('html', $tipe_ada, true);
        $pakai_peta = in_array('peta', $tipe_ada, true);
        $skrip_tambahan = $pakai_peta ? skrip_pilih_lokasi() : '';
        require ROOT . '/admin/_atas.php';
        crud_form($c, $isian, $galat, $aksi === 'ubah' ? $id : 0);
        require ROOT . '/admin/_bawah.php';
        return;
    }

    // Daftar
    $judul_admin = $c['judul'];
    $q = trim((string)($_GET['q'] ?? ''));
    $where = '1=1';
    $param = [];
    if ($q !== '' && $c['kolom_cari']) {
        $where = '(' . implode(' OR ', array_map(fn($k) => "`$k` LIKE ?", $c['kolom_cari'])) . ')';
        $param = array_fill(0, count($c['kolom_cari']), '%' . $q . '%');
    }
    $total = (int)db_nilai("SELECT COUNT(*) FROM `$tabel` WHERE $where", $param);
    $per = (int)$c['per_halaman'];
    $jumlah_hal = max(1, (int)ceil($total / $per));
    $hal = min(max(1, (int)($_GET['hal'] ?? 1)), $jumlah_hal);
    $offset = ($hal - 1) * $per;
    $baris = db_semua("SELECT * FROM `$tabel` WHERE $where ORDER BY {$c['urut']} LIMIT $per OFFSET $offset", $param);
    $kolom_gambar = null;
    foreach ($c['field'] as $f) {
        if ($f['tipe'] === 'gambar') {
            $kolom_gambar = $f['nama'];
            break;
        }
    }

    require ROOT . '/admin/_atas.php';
    ?>
    <?php if ($c['catatan']): ?><p class="text-muted small"><?= $c['catatan'] ?></p><?php endif; ?>
    <div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
        <a href="?aksi=tambah" class="btn btn-sorgum"><i class="bi bi-plus-lg"></i> Tambah <?= e($c['tunggal']) ?></a>
        <?php if ($c['kolom_cari']): ?>
        <form class="d-flex gap-2" method="get">
            <input type="search" name="q" class="form-control" placeholder="Cari…" value="<?= e($q) ?>">
            <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
        </form>
        <?php endif; ?>
    </div>
    <div class="admin-kartu table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr>
                <?php if ($kolom_gambar): ?><th></th><?php endif; ?>
                <?php foreach ($c['daftar'] as $kol): ?><th><?= e($kol['label']) ?></th><?php endforeach; ?>
                <th class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($baris as $b): ?>
            <tr>
                <?php if ($kolom_gambar): ?><td><img src="<?= e(url_gambar($b[$kolom_gambar])) ?>" class="thumb" alt=""></td><?php endif; ?>
                <?php foreach ($c['daftar'] as $kol): ?>
                <td><?= isset($kol['format']) ? $kol['format']($b) : e($b[$kol['kolom']] ?? '') ?></td>
                <?php endforeach; ?>
                <td class="text-end text-nowrap">
                    <?php if ($c['tautan_publik'] && ($tautan = ($c['tautan_publik'])($b))): ?>
                    <a href="<?= e($tautan) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Lihat di situs"><i class="bi bi-eye"></i></a>
                    <?php endif; ?>
                    <a href="?aksi=ubah&amp;id=<?= (int)$b['id'] ?>" class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil"></i></a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus <?= e($c['tunggal']) ?> ini?')">
                        <?= csrf_field() ?><input type="hidden" name="perintah" value="hapus"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$baris): ?><tr><td colspan="<?= count($c['daftar']) + 2 ?>" class="text-muted"><?= $q !== '' ? 'Tidak ada yang cocok.' : 'Belum ada data.' ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= paginasi($hal, $jumlah_hal, fn($i) => '?hal=' . $i . ($q !== '' ? '&q=' . urlencode($q) : '')) ?>
    <?php
    require ROOT . '/admin/_bawah.php';
}

// Baca & validasi isian form. Mengembalikan [data, galat].
function crud_baca_isian(array $c, ?array $lama): array
{
    $data = [];
    $galat = [];
    $unggahan = [];
    foreach ($c['field'] as $f) {
        $n = $f['nama'] ?? '';
        $label = $f['label'];
        $wajib = !empty($f['wajib']);
        $nilai = $_POST[$n] ?? null;
        switch ($f['tipe']) {
            case 'teks':
            case 'email':
            case 'url':
            case 'teks_panjang':
                $v = trim((string)$nilai);
                $maks = $f['maks'] ?? ($f['tipe'] === 'teks_panjang' ? 2000 : 200);
                if ($wajib && $v === '') {
                    $galat[] = "$label wajib diisi.";
                } elseif (mb_strlen($v) > $maks) {
                    $galat[] = "$label maksimal $maks karakter.";
                } elseif ($v !== '' && $f['tipe'] === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                    $galat[] = "$label tidak valid.";
                } elseif ($v !== '' && $f['tipe'] === 'url' && !preg_match('#^https?://#i', $v)) {
                    $galat[] = "$label harus diawali http:// atau https://";
                }
                $data[$n] = $v;
                break;
            case 'html':
                $v = bersihkan_html((string)$nilai);
                if ($wajib && trim(strip_tags($v, '<img>')) === '') {
                    $galat[] = "$label wajib diisi.";
                }
                $data[$n] = $v;
                break;
            case 'pilihan':
                $opsi = array_keys($f['opsi']);
                $data[$n] = in_array((string)$nilai, array_map('strval', $opsi), true) ? (string)$nilai : (string)($f['bawaan'] ?? $opsi[0]);
                break;
            case 'angka':
                $v = trim(str_replace(',', '.', (string)$nilai));
                if ($v === '') {
                    if ($wajib) {
                        $galat[] = "$label wajib diisi.";
                    }
                    $data[$n] = $wajib ? 0 : ($f['bawaan'] ?? null);
                } elseif (!is_numeric($v)) {
                    $galat[] = "$label harus berupa angka.";
                    $data[$n] = $v;
                } else {
                    $data[$n] = $v + 0;
                    if (isset($f['min']) && $data[$n] < $f['min']) {
                        $galat[] = "$label minimal {$f['min']}.";
                    }
                }
                break;
            case 'tanggal':
            case 'tanggal_waktu':
                $v = trim((string)$nilai);
                if ($v === '') {
                    if ($wajib) {
                        $galat[] = "$label wajib diisi.";
                    }
                    $data[$n] = null;
                } elseif (($t = strtotime($v)) === false) {
                    $galat[] = "$label tidak valid.";
                    $data[$n] = null;
                } else {
                    $data[$n] = date($f['tipe'] === 'tanggal' ? 'Y-m-d' : 'Y-m-d H:i:s', $t);
                }
                break;
            case 'centang':
                $data[$n] = !empty($nilai) ? 1 : 0;
                break;
            case 'peta':
                foreach (['lintang' => [-90, 90], 'bujur' => [-180, 180]] as $k => [$min, $maks]) {
                    $v = trim(str_replace(',', '.', (string)($_POST[$k] ?? '')));
                    if ($v === '') {
                        $data[$k] = null;
                    } elseif (!is_numeric($v) || $v < $min || $v > $maks) {
                        $galat[] = ucfirst($k) . ' tidak valid.';
                        $data[$k] = null;
                    } else {
                        $data[$k] = $v + 0;
                    }
                }
                break;
            case 'gambar':
                $data[$n] = $lama[$n] ?? null;
                $unggahan[] = $f;
                if ($wajib && empty($_FILES[$n]['name']) && !$data[$n]) {
                    $galat[] = "$label wajib diunggah.";
                }
                break;
        }
    }

    // Gambar diproses terakhir, hanya bila isian lain valid (agar tidak meninggalkan berkas yatim)
    if (!$galat) {
        foreach ($unggahan as $f) {
            $n = $f['nama'];
            if (!empty($_FILES[$n]['name'])) {
                try {
                    $baru = simpan_gambar($_FILES[$n], $c['folder']);
                    hapus_gambar($data[$n]);
                    $data[$n] = $baru;
                } catch (RuntimeException $ex) {
                    $galat[] = $f['label'] . ': ' . $ex->getMessage();
                }
            } elseif (!empty($_POST['hapus_' . $n]) && empty($f['wajib'])) {
                hapus_gambar($data[$n]);
                $data[$n] = null;
            }
        }
    }
    return [$data, $galat];
}

function crud_form(array $c, array $isian, array $galat, int $id): void
{
    $utama = array_filter($c['field'], fn($f) => empty($f['sisi']));
    $sisi = array_filter($c['field'], fn($f) => !empty($f['sisi']));
    $ada_sisi = (bool)$sisi;
    ?>
    <?php if ($galat): ?><div class="alert alert-danger"><?= implode('<br>', array_map('e', $galat)) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="row g-3" action="?aksi=<?= $id ? 'ubah&amp;id=' . $id : 'tambah' ?>">
        <?= csrf_field() ?>
        <div class="<?= $ada_sisi ? 'col-lg-8' : 'col-lg-9' ?>">
            <div class="admin-kartu"><div class="row g-3">
                <?php foreach ($utama as $f) crud_field($f, $isian); ?>
            </div>
            <?php if (!$ada_sisi): ?>
                <div class="mt-3"><button class="btn btn-sorgum"><i class="bi bi-save"></i> Simpan</button>
                <a href="<?= url('admin/' . $c['modul'] . '.php') ?>" class="btn btn-link">Batal</a></div>
            <?php endif; ?>
            </div>
        </div>
        <?php if ($ada_sisi): ?>
        <div class="col-lg-4">
            <div class="admin-kartu"><div class="row g-3">
                <?php foreach ($sisi as $f) crud_field($f, $isian); ?>
                <div class="col-12">
                    <button class="btn btn-sorgum w-100"><i class="bi bi-save"></i> Simpan</button>
                    <a href="<?= url('admin/' . $c['modul'] . '.php') ?>" class="btn btn-link w-100">Batal</a>
                </div>
            </div></div>
        </div>
        <?php endif; ?>
    </form>
    <?php
}

function crud_field(array $f, array $isian): void
{
    $n = $f['nama'] ?? '';
    $v = $isian[$n] ?? null;
    $lebar = $f['lebar'] ?? 'col-12';
    $wajib = !empty($f['wajib']);
    $label = e($f['label']) . ($wajib ? ' <span class="text-danger">*</span>' : '');
    $bantuan = !empty($f['bantuan']) ? '<div class="form-text">' . $f['bantuan'] . '</div>' : '';
    $id = 'f_' . preg_replace('/\W/', '', $n ?: 'peta');
    echo '<div class="' . e($lebar) . '">';
    switch ($f['tipe']) {
        case 'teks':
        case 'email':
        case 'url':
            $tipe = ['teks' => 'text', 'email' => 'email', 'url' => 'url'][$f['tipe']];
            echo "<label class=\"form-label\" for=\"$id\">$label</label><input type=\"$tipe\" id=\"$id\" name=\"" . e($n) . '" class="form-control" maxlength="' . (int)($f['maks'] ?? 200) . '" value="' . e($v) . '"'
                . ($wajib ? ' required' : '') . (!empty($f['placeholder']) ? ' placeholder="' . e($f['placeholder']) . '"' : '') . '>';
            break;
        case 'teks_panjang':
            echo "<label class=\"form-label\" for=\"$id\">$label</label><textarea id=\"$id\" name=\"" . e($n) . '" class="form-control" rows="' . (int)($f['baris'] ?? 3) . '" maxlength="' . (int)($f['maks'] ?? 2000) . '"' . ($wajib ? ' required' : '') . '>' . e($v) . '</textarea>';
            break;
        case 'html':
            echo "<label class=\"form-label\">$label</label><textarea name=\"" . e($n) . '" class="wysiwyg">' . e($v) . '</textarea>';
            break;
        case 'pilihan':
            echo "<label class=\"form-label\" for=\"$id\">$label</label><select id=\"$id\" name=\"" . e($n) . '" class="form-select">';
            foreach ($f['opsi'] as $k => $lbl) {
                echo '<option value="' . e($k) . '"' . ((string)$v === (string)$k ? ' selected' : '') . '>' . e($lbl) . '</option>';
            }
            echo '</select>';
            break;
        case 'angka':
            echo "<label class=\"form-label\" for=\"$id\">$label</label><input type=\"number\" step=\"any\" id=\"$id\" name=\"" . e($n) . '" class="form-control" value="' . e($v) . '"' . ($wajib ? ' required' : '') . '>';
            break;
        case 'tanggal':
            echo "<label class=\"form-label\" for=\"$id\">$label</label><input type=\"date\" id=\"$id\" name=\"" . e($n) . '" class="form-control" value="' . e($v ? date('Y-m-d', strtotime($v)) : '') . '"' . ($wajib ? ' required' : '') . '>';
            break;
        case 'tanggal_waktu':
            echo "<label class=\"form-label\" for=\"$id\">$label</label><input type=\"datetime-local\" id=\"$id\" name=\"" . e($n) . '" class="form-control" value="' . e($v ? date('Y-m-d\TH:i', strtotime($v)) : '') . '"' . ($wajib ? ' required' : '') . '>';
            break;
        case 'centang':
            echo '<div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" name="' . e($n) . "\" value=\"1\" id=\"$id\"" . ($v ? ' checked' : '') . "><label class=\"form-check-label\" for=\"$id\">" . e($f['label']) . '</label></div>';
            break;
        case 'gambar':
            echo "<label class=\"form-label\">$label</label>";
            if ($v) {
                echo '<img src="' . e(url_gambar($v)) . '" class="img-fluid rounded mb-2 d-block" alt="">';
                if (!$wajib) {
                    echo '<div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="hapus_' . e($n) . "\" value=\"1\" id=\"h$id\"><label class=\"form-check-label\" for=\"h$id\">Hapus gambar</label></div>";
                }
            }
            echo '<input type="file" name="' . e($n) . '" class="form-control" accept="image/jpeg,image/png,image/webp"><div class="form-text">JPG/PNG/WEBP hingga 8 MB — otomatis diperkecil.</div>';
            break;
        case 'peta':
            echo "<label class=\"form-label\">$label</label><div class=\"small text-muted mb-1\">Klik peta untuk menaruh titik, atau tekan tombol GPS saat berada di lokasi.</div>"
                . '<div id="peta" style="height:280px" class="rounded"></div><div class="row g-2 mt-1">'
                . '<div class="col"><input name="lintang" id="lintang" class="form-control form-control-sm" placeholder="Lintang" value="' . e($isian['lintang'] ?? '') . '"></div>'
                . '<div class="col"><input name="bujur" id="bujur" class="form-control form-control-sm" placeholder="Bujur" value="' . e($isian['bujur'] ?? '') . '"></div></div>'
                . '<button type="button" class="btn btn-sm btn-outline-secondary mt-2" id="lokasiSaya"><i class="bi bi-crosshair"></i> Pakai lokasi saya (GPS)</button>';
            break;
    }
    echo $bantuan . '</div>';
}

function skrip_pilih_lokasi(): string
{
    $pusat = json_encode([(float)pengaturan('peta_lintang', '-6.83'), (float)pengaturan('peta_bujur', '108.505')]);
    return <<<JS
<script>
(function () {
    var inLat = document.getElementById('lintang'), inLng = document.getElementById('bujur');
    if (!inLat || !window.L) return;
    var awal = (inLat.value && inLng.value) ? [parseFloat(inLat.value), parseFloat(inLng.value)] : null;
    var peta = L.map('peta').setView(awal || $pusat, awal ? 16 : 14);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(peta);
    var titik = null;
    function isi(ll) { inLat.value = ll.lat.toFixed(7); inLng.value = ll.lng.toFixed(7); }
    function pasang(ll) {
        if (!titik) { titik = L.marker(ll, { draggable: true }).addTo(peta); titik.on('dragend', function () { isi(titik.getLatLng()); }); }
        titik.setLatLng(ll); isi(ll);
    }
    if (awal) pasang(L.latLng(awal[0], awal[1]));
    peta.on('click', function (ev) { pasang(ev.latlng); });
    document.getElementById('lokasiSaya').addEventListener('click', function () {
        if (!navigator.geolocation) { alert('Perangkat tidak mendukung GPS.'); return; }
        navigator.geolocation.getCurrentPosition(function (pos) {
            var ll = L.latLng(pos.coords.latitude, pos.coords.longitude); pasang(ll); peta.setView(ll, 17);
        }, function () { alert('Lokasi tidak dapat diambil. Izinkan akses lokasi di browser.'); }, { enableHighAccuracy: true });
    });
})();
</script>
JS;
}
