<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$name = $_GET['file'] ?? '';
if (!is_string($name) || !preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $name)) {
    abort_page(404, 'Không tìm thấy ảnh', 'Tệp ảnh không tồn tại.');
}
$path = $config['storage_path'] . '/uploads/' . $name;
if (!is_file($path)) {
    abort_page(404, 'Không tìm thấy ảnh', 'Tệp ảnh không tồn tại.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    abort_page(404, 'Không tìm thấy ảnh', 'Loại tệp không được hỗ trợ.');
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($path));
header('Cache-Control: public, max-age=86400');
readfile($path);
