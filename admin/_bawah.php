    </main>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($pakai_editor)): ?>
<!-- Editor WYSIWYG TinyMCE 7.9.3 (lisensi GPLv2+), disimpan lokal di assets/vendor/tinymce -->
<script src="<?= url('assets/vendor/tinymce/tinymce.min.js') ?>"></script>
<script>
tinymce.init({
    selector: 'textarea.wysiwyg',
    license_key: 'gpl',
    language: 'id',
    height: 420,
    menubar: false,
    branding: false,
    promotion: false,
    plugins: 'lists link image table autolink wordcount',
    toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | link image table | blockquote | removeformat',
    block_formats: 'Paragraf=p; Judul 2=h2; Judul 3=h3; Judul 4=h4',
    relative_urls: false,
    remove_script_host: false,
    image_caption: true,
    image_dimensions: false,
    automatic_uploads: true,
    paste_data_images: false,
    file_picker_types: 'image',
    // Unggah gambar langsung dari editor (dikompres otomatis di server)
    images_upload_handler: function (blobInfo) {
        return new Promise(function (berhasil, gagal) {
            var fd = new FormData();
            fd.append('file', blobInfo.blob(), blobInfo.filename());
            fetch('<?= url('admin/unggah.php') ?>', {
                method: 'POST', body: fd, credentials: 'same-origin',
                headers: { 'X-CSRF-Token': document.querySelector('meta[name=csrf]').content }
            }).then(function (r) { return r.json(); }).then(function (j) {
                j.location ? berhasil(j.location) : gagal(j.galat || 'Gagal mengunggah gambar.');
            }).catch(function () { gagal('Gagal mengunggah gambar.'); });
        });
    },
    file_picker_callback: function (cb) {
        var input = document.createElement('input');
        input.type = 'file'; input.accept = 'image/jpeg,image/png,image/webp';
        input.onchange = function () {
            var f = input.files[0]; if (!f) return;
            var ed = tinymce.activeEditor, id = 'unggah' + Date.now();
            var blobInfo = ed.editorUpload.blobCache.create(id, f, '');
            ed.editorUpload.blobCache.add(blobInfo);
            cb(blobInfo.blobUri(), { title: f.name });
        };
        input.click();
    },
    setup: function (ed) { ed.on('change', function () { ed.save(); }); }
});
// Pastikan gambar sudah terunggah sebelum form dikirim
document.querySelectorAll('form').forEach(function (f) {
    if (!f.querySelector('textarea.wysiwyg')) return;
    f.addEventListener('submit', function (ev) {
        if (f.dataset.siap) return;
        ev.preventDefault();
        var tombol = ev.submitter;
        Promise.all(tinymce.get().map(function (ed) { return ed.uploadImages(); })).then(function () {
            tinymce.triggerSave();
            f.dataset.siap = 1;
            if (f.requestSubmit) { tombol ? f.requestSubmit(tombol) : f.requestSubmit(); } else { f.submit(); }
        });
    });
});
</script>
<?php endif; ?>
<?php if (!empty($pakai_peta)): ?><script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script><?php endif; ?>
<?= $skrip_tambahan ?? '' ?>
</body>
</html>
