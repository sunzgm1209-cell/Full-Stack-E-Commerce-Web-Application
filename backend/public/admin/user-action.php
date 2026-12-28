<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';
$actor = require_admin();
post_only();
verify_csrf();
$id = positive_id($_POST['id'] ?? null);
if (!$id) {
    abort_page(400, 'Người dùng không hợp lệ', 'Hãy chọn tài khoản từ danh sách người dùng.');
}
try {
    $action = text_input('action');
    $temporary = admin_user_action((int) $actor['id'], $id, $action, password_input('admin_password'));
    if ($temporary !== null) {
        $_SESSION['temporary_password'] = ['target_id' => $id, 'password' => $temporary, 'expires' => time() + 120];
        flash('success', 'Đã reset mật khẩu và kết thúc các phiên đăng nhập cũ.');
    } else {
        flash('success', $action === 'lock' ? 'Đã khóa tài khoản.' : 'Đã mở khóa tài khoản.');
    }
} catch (DomainException $error) {
    flash('error', $error->getMessage());
}
redirect('admin/user.php?id=' . $id);
