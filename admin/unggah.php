<?php
// Penerima unggahan gambar dari editor TinyMCE. Mengembalikan JSON {location} atau {galat}.
require dirname(__DIR__) . '/includes/init.php';

header('Content-Type: application/json; charset=utf-8');
if (!pengguna_aktif() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    exit(json_encode(['galat' => 'Sesi berakhir. Silakan masuk lagi.']));
}
if (!hash_equals(csrf_token(), (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
    http_response_code(400);
    exit(json_encode(['galat' => 'Token keamanan tidak valid.']));
}
try {
    $jalur = simpan_gambar($_FILES['file'] ?? [], 'konten');
    echo json_encode(['location' => url('uploads/' . $jalur)]);
} catch (RuntimeException $ex) {
    http_response_code(422);
    echo json_encode(['galat' => $ex->getMessage()]);
}
