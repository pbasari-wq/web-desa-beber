<?php
// Berita & pengumuman dengan alur verifikasi berjenjang:
// Kontributor menulis → "Ajukan verifikasi" → Editor/Sekdes memeriksa → "Tayangkan" atau "Kembalikan" dengan catatan.
require dirname(__DIR__) . '/includes/init.php';
wajib_modul('berita');

$menu_admin = 'berita';
$saya = pengguna_aktif();
$verifikator = boleh_terbitkan();
$aksi = (string)($_GET['aksi'] ?? 'daftar');
$id = (int)($_GET['id'] ?? 0);
$label_status = ['draf' => 'Draf', 'menunggu' => 'Menunggu verifikasi', 'terbit' => 'Tayang'];

// Kontributor hanya boleh menyentuh tulisannya sendiri yang belum tayang
function boleh_ubah_berita(array $b): bool
{
    return boleh_terbitkan() || ((int)$b['penulis_id'] === pengguna_aktif()['id'] && $b['status'] !== 'terbit');
}

// ---------- Proses form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $perintah = (string)($_POST['perintah'] ?? 'draf');

    if ($perintah === 'hapus') {
        $lama = db_satu('SELECT * FROM berita WHERE id = ?', [(int)$_POST['id']]);
        if ($lama && boleh_ubah_berita($lama)) {
            db_jalan('DELETE FROM berita WHERE id = ?', [$lama['id']]);
            hapus_gambar($lama['gambar']);
            flash('sukses', 'Tulisan dihapus.');
        }
        alihkan('admin/berita.php');
    }

    $lama = $id ? db_satu('SELECT * FROM berita WHERE id = ?', [$id]) : null;
    if ($id && (!$lama || !boleh_ubah_berita($lama))) {
        flash('galat', 'Anda tidak dapat mengubah tulisan ini.');
        alihkan('admin/berita.php');
    }

    $data = [
        'jenis' => ($_POST['jenis'] ?? '') === 'pengumuman' ? 'pengumuman' : 'berita',
        'judul' => trim((string)($_POST['judul'] ?? '')),
        'ringkasan' => trim((string)($_POST['ringkasan'] ?? '')),
        'isi' => bersihkan_html((string)($_POST['isi'] ?? '')),
    ];
    $galat = [];
    if ($data['judul'] === '' || mb_strlen($data['judul']) > 200) $galat[] = 'Judul wajib diisi (maks. 200 karakter).';
    if (mb_strlen($data['ringkasan']) > 300) $galat[] = 'Ringkasan maksimal 300 karakter.';
    if (in_array($perintah, ['ajukan', 'terbit'], true) && trim(strip_tags($data['isi'], '<img>')) === '') $galat[] = 'Isi tulisan masih kosong.';

    // Status baru berdasarkan tombol yang ditekan dan peran
    $catatan = $lama['catatan_verifikasi'] ?? null;
    $diverifikasi = $lama['diverifikasi_oleh'] ?? null;
    $status = match (true) {
        $perintah === 'terbit' && $verifikator => 'terbit',
        $perintah === 'ajukan' => 'menunggu',
        $perintah === 'kembalikan' && $verifikator => 'draf',
        default => 'draf',
    };
    if ($perintah === 'kembalikan' && $verifikator) {
        $catatan = trim(mb_substr((string)($_POST['catatan'] ?? ''), 0, 500));
        if ($catatan === '') $galat[] = 'Tuliskan catatan untuk penulis saat mengembalikan tulisan.';
    }
    if ($status === 'terbit') {
        $catatan = null;
        $diverifikasi = $saya['id'];
    }
    if ($status === 'menunggu') {
        $catatan = null;
    }

    $terbit_pada = $lama['terbit_pada'] ?? null;
    if ($verifikator && trim((string)($_POST['terbit_pada'] ?? '')) !== '') {
        $t = strtotime((string)$_POST['terbit_pada']);
        $terbit_pada = $t ? date('Y-m-d H:i:s', $t) : $terbit_pada;
    }
    if ($status === 'terbit' && !$terbit_pada) {
        $terbit_pada = date('Y-m-d H:i:s');
    }

    $gambar = $lama['gambar'] ?? null;
    if (!$galat && !empty($_FILES['gambar']['name'])) {
        try {
            $baru = simpan_gambar($_FILES['gambar'], 'berita');
            hapus_gambar($gambar);
            $gambar = $baru;
        } catch (RuntimeException $ex) {
            $galat[] = $ex->getMessage();
        }
    }
    if (!$galat && !empty($_POST['hapus_gambar'])) {
        hapus_gambar($gambar);
        $gambar = null;
    }

    if (!$galat) {
        $slug = slug_unik('berita', $data['judul'], $id);
        $param = [$data['jenis'], $data['judul'], $slug, $data['ringkasan'], $data['isi'], $gambar, $status, $catatan, $diverifikasi, $terbit_pada];
        if ($lama) {
            db_jalan('UPDATE berita SET jenis=?, judul=?, slug=?, ringkasan=?, isi=?, gambar=?, status=?, catatan_verifikasi=?, diverifikasi_oleh=?, terbit_pada=? WHERE id=?', [...$param, $id]);
        } else {
            db_jalan('INSERT INTO berita (jenis, judul, slug, ringkasan, isi, gambar, status, catatan_verifikasi, diverifikasi_oleh, terbit_pada, penulis_id) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [...$param, $saya['id']]);
        }
        flash('sukses', match ($perintah) {
            'terbit' => $verifikator ? (strtotime((string)$terbit_pada) > time() ? 'Tulisan dijadwalkan tayang ' . tanggal_indo($terbit_pada) . ' ' . jam($terbit_pada) . '.' : 'Tulisan ditayangkan.') : 'Tulisan disimpan.',
            'ajukan' => 'Tulisan diajukan. Menunggu verifikasi Sekretaris Desa/editor.',
            'kembalikan' => 'Tulisan dikembalikan ke penulis dengan catatan.',
            default => 'Draf disimpan.',
        });
        alihkan('admin/berita.php');
    }
    $aksi = $id ? 'ubah' : 'tambah';
    $b = array_merge($lama ?? [], $data, ['gambar' => $gambar, 'terbit_pada' => $terbit_pada, 'status' => $lama['status'] ?? 'draf', 'catatan_verifikasi' => $lama['catatan_verifikasi'] ?? null]);
}

// ---------- Tampilan ----------
if ($aksi === 'tambah' || $aksi === 'ubah') {
    if (!isset($b)) {
        $b = $aksi === 'ubah' ? db_satu('SELECT * FROM berita WHERE id = ?', [$id])
            : ['jenis' => ($_GET['jenis'] ?? '') === 'pengumuman' ? 'pengumuman' : 'berita', 'judul' => '', 'ringkasan' => '', 'isi' => '', 'status' => 'draf', 'gambar' => null, 'terbit_pada' => null, 'catatan_verifikasi' => null, 'penulis_id' => $saya['id']];
        if (!$b) alihkan('admin/berita.php');
        if (!boleh_ubah_berita($b)) {
            flash('galat', 'Tulisan yang sudah tayang hanya dapat diubah oleh editor.');
            alihkan('admin/berita.php');
        }
    }
    $penulis = !empty($b['penulis_id']) ? db_nilai('SELECT nama FROM pengguna WHERE id = ?', [$b['penulis_id']]) : null;
    $judul_admin = $aksi === 'ubah' ? 'Ubah Tulisan' : 'Tulis Berita / Pengumuman';
    $pakai_editor = true;
    require __DIR__ . '/_atas.php';
    ?>
    <?php if (!empty($galat)): ?><div class="alert alert-danger"><?= implode('<br>', array_map('e', $galat)) ?></div><?php endif; ?>
    <?php if ($b['status'] === 'draf' && !empty($b['catatan_verifikasi'])): ?><div class="alert alert-warning"><i class="bi bi-chat-left-text"></i> <strong>Catatan verifikator:</strong> <?= e($b['catatan_verifikasi']) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="row g-3" action="?aksi=<?= $aksi === 'ubah' ? 'ubah&amp;id=' . (int)$id : 'tambah' ?>">
        <?= csrf_field() ?>
        <div class="col-lg-8">
            <div class="admin-kartu">
                <div class="mb-3"><label class="form-label" for="judul">Judul <span class="text-danger">*</span></label><input id="judul" name="judul" class="form-control form-control-lg" required maxlength="200" value="<?= e($b['judul']) ?>"></div>
                <div class="mb-3"><label class="form-label" for="ringkasan">Ringkasan <span class="text-muted small">(tampil di daftar, maks. 300 karakter)</span></label><textarea id="ringkasan" name="ringkasan" class="form-control" rows="2" maxlength="300"><?= e($b['ringkasan']) ?></textarea></div>
                <label class="form-label">Isi</label>
                <textarea name="isi" class="wysiwyg"><?= e($b['isi']) ?></textarea>
                <p class="form-text">Tips menulis berita desa: jawab <em>apa, siapa, kapan, di mana, mengapa, bagaimana</em> di paragraf awal.</p>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="admin-kartu mb-3">
                <p class="small mb-2">Status: <span class="badge status-<?= e($b['status']) ?>"><?= e($label_status[$b['status']]) ?></span><?= $penulis ? ' · oleh ' . e($penulis) : '' ?></p>
                <div class="mb-3"><label class="form-label" for="jenis">Jenis</label>
                    <select id="jenis" name="jenis" class="form-select">
                        <option value="berita"<?= $b['jenis'] === 'berita' ? ' selected' : '' ?>>Berita</option>
                        <option value="pengumuman"<?= $b['jenis'] === 'pengumuman' ? ' selected' : '' ?>>Pengumuman</option>
                    </select></div>
                <?php if ($verifikator): ?>
                <div class="mb-3"><label class="form-label" for="tp">Waktu tayang</label><input id="tp" type="datetime-local" name="terbit_pada" class="form-control" value="<?= e($b['terbit_pada'] ? date('Y-m-d\TH:i', strtotime($b['terbit_pada'])) : '') ?>">
                    <div class="form-text">Kosongkan untuk tayang sekarang. Isi waktu mendatang untuk menjadwalkan.</div></div>
                <div class="d-grid gap-2">
                    <button name="perintah" value="terbit" class="btn btn-sorgum"><i class="bi bi-send-check"></i> <?= $b['status'] === 'terbit' ? 'Simpan & tetap tayang' : 'Tayangkan' ?></button>
                    <button name="perintah" value="draf" class="btn btn-outline-secondary"><?= $b['status'] === 'terbit' ? 'Tarik dari tayangan (jadi draf)' : 'Simpan sebagai draf' ?></button>
                </div>
                <?php if ($b['status'] === 'menunggu'): ?>
                <hr>
                <label class="form-label small" for="catatan">Kembalikan ke penulis dengan catatan</label>
                <textarea id="catatan" name="catatan" class="form-control form-control-sm mb-2" rows="2" maxlength="500" placeholder="Mis. lengkapi waktu dan tempat kegiatan"></textarea>
                <button name="perintah" value="kembalikan" class="btn btn-sm btn-outline-danger w-100" formnovalidate><i class="bi bi-arrow-return-left"></i> Kembalikan</button>
                <?php endif; ?>
                <?php else: ?>
                <div class="d-grid gap-2">
                    <button name="perintah" value="ajukan" class="btn btn-sorgum"><i class="bi bi-send"></i> Ajukan untuk verifikasi</button>
                    <button name="perintah" value="draf" class="btn btn-outline-secondary">Simpan sebagai draf</button>
                </div>
                <p class="form-text mb-0">Tulisan tayang setelah diperiksa Sekretaris Desa/editor.</p>
                <?php endif; ?>
                <a href="<?= url('admin/berita.php') ?>" class="btn btn-link w-100 mt-1">Batal</a>
            </div>
            <div class="admin-kartu">
                <label class="form-label">Gambar sampul</label>
                <?php if ($b['gambar']): ?>
                <img src="<?= e(url_gambar($b['gambar'])) ?>" class="img-fluid rounded mb-2" alt="">
                <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="hapus_gambar" value="1" id="hg"><label class="form-check-label" for="hg">Hapus gambar</label></div>
                <?php endif; ?>
                <input type="file" name="gambar" class="form-control" accept="image/jpeg,image/png,image/webp">
                <div class="form-text">Foto dari HP langsung saja — otomatis diperkecil.</div>
            </div>
        </div>
    </form>
    <?php
} else {
    $judul_admin = 'Berita & Pengumuman';
    $filter = (string)($_GET['status'] ?? '');
    $where = [];
    $param = [];
    if (!$verifikator) {
        $where[] = 'b.penulis_id = ?';
        $param[] = $saya['id'];
    }
    if (isset($label_status[$filter])) {
        $where[] = 'b.status = ?';
        $param[] = $filter;
    }
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q !== '') {
        $where[] = 'b.judul LIKE ?';
        $param[] = '%' . $q . '%';
    }
    $sql_where = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $total = (int)db_nilai("SELECT COUNT(*) FROM berita b $sql_where", $param);
    $per = 25;
    $jumlah_hal = max(1, (int)ceil($total / $per));
    $hal = min(max(1, (int)($_GET['hal'] ?? 1)), $jumlah_hal);
    $offset = ($hal - 1) * $per;
    $daftar = db_semua("SELECT b.*, p.nama AS penulis FROM berita b LEFT JOIN pengguna p ON p.id = b.penulis_id $sql_where
                        ORDER BY FIELD(b.status, 'menunggu', 'draf', 'terbit'), COALESCE(b.terbit_pada, b.diperbarui) DESC LIMIT $per OFFSET $offset", $param);
    require __DIR__ . '/_atas.php';
    ?>
    <div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
        <div class="d-flex gap-2 flex-wrap">
            <a href="?aksi=tambah" class="btn btn-sorgum"><i class="bi bi-plus-lg"></i> Tulis berita</a>
            <a href="?aksi=tambah&amp;jenis=pengumuman" class="btn btn-outline-sorgum"><i class="bi bi-megaphone"></i> Buat pengumuman</a>
        </div>
        <form class="d-flex gap-2" method="get">
            <select name="status" class="form-select" onchange="this.form.submit()" aria-label="Filter status">
                <option value="">Semua status</option>
                <?php foreach ($label_status as $k => $l): ?><option value="<?= $k ?>"<?= $filter === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
            <input type="search" name="q" class="form-control" placeholder="Cari judul…" value="<?= e($q) ?>">
            <button class="btn btn-outline-secondary" aria-label="Cari"><i class="bi bi-search"></i></button>
        </form>
    </div>
    <div class="admin-kartu table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th></th><th>Judul</th><th>Status</th><th>Penulis</th><th>Tayang</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $b): ?>
            <tr>
                <td><img src="<?= e(url_gambar($b['gambar'])) ?>" class="thumb" alt=""></td>
                <td><?= e($b['judul']) ?><?php if ($b['jenis'] === 'pengumuman'): ?> <span class="lencana pengumuman">Pengumuman</span><?php endif; ?></td>
                <td><span class="badge status-<?= e($b['status']) ?>"><?= e($label_status[$b['status']]) ?></span>
                    <?php if ($b['status'] === 'terbit' && strtotime((string)$b['terbit_pada']) > time()): ?><span class="badge bg-info text-dark">Terjadwal</span><?php endif; ?></td>
                <td class="small"><?= e($b['penulis'] ?? '-') ?></td>
                <td class="small"><?= e(tanggal_indo($b['terbit_pada'])) ?></td>
                <td class="text-end text-nowrap">
                    <?php if ($b['status'] === 'terbit'): ?><a href="<?= url('berita.php?slug=' . urlencode($b['slug'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Lihat"><i class="bi bi-eye"></i></a><?php endif; ?>
                    <?php if (boleh_ubah_berita($b)): ?>
                    <a href="?aksi=ubah&amp;id=<?= (int)$b['id'] ?>" class="btn btn-sm btn-outline-primary" title="<?= $b['status'] === 'menunggu' && $verifikator ? 'Periksa' : 'Ubah' ?>"><i class="bi bi-<?= $b['status'] === 'menunggu' && $verifikator ? 'check2-square' : 'pencil' ?>"></i></a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus tulisan ini?')">
                        <?= csrf_field() ?><input type="hidden" name="perintah" value="hapus"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><tr><td colspan="6" class="text-muted">Belum ada tulisan.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= paginasi($hal, $jumlah_hal, fn($i) => '?hal=' . $i . ($filter ? '&status=' . $filter : '') . ($q !== '' ? '&q=' . urlencode($q) : '')) ?>
    <?php
}
require __DIR__ . '/_bawah.php';
