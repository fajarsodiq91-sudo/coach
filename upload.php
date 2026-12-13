<?php
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');
startAppSession();
requireAuth();

function slugify(string $s): string
{
    $s = strtolower($s);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-');
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'method not allowed']);
        exit;
    }

    $name = (string)($_POST['name'] ?? '');
    if ($name === '') {
        http_response_code(400);
        echo json_encode(['error' => 'missing name']);
        exit;
    }
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['error' => 'upload gagal']);
        exit;
    }

    $file = $_FILES['file'];
    $maxBytes = 5 * 1024 * 1024; // 5 MB
    if ($file['size'] > $maxBytes) {
        http_response_code(400);
        echo json_encode(['error' => 'file terlalu besar (maks 5 MB)']);
        exit;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($allowed[$mime])) {
        http_response_code(400);
        echo json_encode(['error' => 'format gambar tidak didukung (jpg/png/webp/gif)']);
        exit;
    }

    $dir = __DIR__ . '/uploads/exercises';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $slug = slugify($name);
    if ($slug === '') {
        http_response_code(400);
        echo json_encode(['error' => 'nama gerakan tidak valid']);
        exit;
    }

    // Hapus file lama dengan ekstensi lain agar tidak menumpuk.
    foreach ($allowed as $ext) {
        $old = $dir . '/' . $slug . '.' . $ext;
        if (is_file($old)) {
            unlink($old);
        }
    }

    $ext = $allowed[$mime];
    $dest = $dir . '/' . $slug . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        http_response_code(500);
        echo json_encode(['error' => 'gagal menyimpan file']);
        exit;
    }

    echo json_encode(['ok' => true, 'path' => 'uploads/exercises/' . $slug . '.' . $ext . '?v=' . time()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
