</main>
<?php $halaman_lain = db_semua("SELECT judul, slug FROM halaman WHERE kelompok = 'lainnya' AND tampil = 1 ORDER BY urutan, id"); ?>
<footer class="footer-desa">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <h2 class="h5 footer-judul"><?= e(pengaturan('nama_desa')) ?></h2>
                <p class="mb-1"><?= e(pengaturan('kecamatan')) ?>, <?= e(pengaturan('kabupaten')) ?></p>
                <p class="mb-0"><?= e(pengaturan('provinsi')) ?></p>
            </div>
            <div class="col-md-4">
                <h2 class="h6 footer-judul">Kontak</h2>
                <p class="mb-1"><i class="bi bi-geo-alt"></i> <?= e(pengaturan('alamat')) ?></p>
                <?php if (pengaturan('jam_layanan')): ?><p class="mb-1"><i class="bi bi-clock"></i> <?= e(pengaturan('jam_layanan')) ?></p><?php endif; ?>
                <?php if (pengaturan('telepon')): ?><p class="mb-1"><i class="bi bi-telephone"></i> <?= e(pengaturan('telepon')) ?></p><?php endif; ?>
                <?php if (pengaturan('email')): ?><p class="mb-1"><i class="bi bi-envelope"></i> <?= e(pengaturan('email')) ?></p><?php endif; ?>
            </div>
            <div class="col-6 col-md-2">
                <h2 class="h6 footer-judul">Jelajahi</h2>
                <ul class="list-unstyled mb-0">
                    <li><a href="<?= url('potensi.php') ?>">Peta Potensi</a></li>
                    <li><a href="<?= url('layanan.php') ?>">Layanan</a></li>
                    <li><a href="<?= url('produk.php') ?>">Produk Warga</a></li>
                    <li><a href="<?= url('agenda.php') ?>">Agenda</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-2">
                <h2 class="h6 footer-judul">Lainnya</h2>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($halaman_lain as $h): ?><li><a href="<?= url('halaman.php?slug=' . urlencode($h['slug'])) ?>"><?= e($h['judul']) ?></a></li><?php endforeach; ?>
                    <li><a href="<?= url('admin/') ?>">Masuk pengelola</a></li>
                </ul>
            </div>
        </div>
        <hr>
        <p class="small mb-0">© <?= date('Y') ?> Pemerintah <?= e(pengaturan('nama_desa')) ?>. Dikembangkan bersama Program Pengabdian kepada Masyarakat Fakultas Teknik Universitas Pasundan.</p>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($pakai_peta)): ?>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>
<?php if (!empty($pakai_grafik)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.js"></script>
<?php endif; ?>
<?= $skrip_tambahan ?? '' ?>
</body>
</html>
