<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$actor = require_user(true);
$id = positive_id($_GET['id'] ?? null);
if (!$id || ($actor['role'] !== 'admin' && $id !== (int) $actor['id'])) {
    abort_page(403, 'Không có quyền xem ảnh', 'Bạn chỉ có thể xem ảnh đại diện của tài khoản mình.');
}
$target = one('SELECT avatar_path FROM users WHERE id = ?', [$id]);
if (!$target) {
    abort_page(404, 'Không tìm thấy người dùng', 'Tài khoản không tồn tại.');
}
$path = avatar_file($target['avatar_path']);
if (!$path || !is_file($path)) {
    redirect('assets/images/avatar-default.svg');
}
header('Content-Type: image/png');
header('Content-Disposition: inline; filename="avatar.png"');
header('Content-Length: ' . filesize($path));
session_write_close();
readfile($path);
