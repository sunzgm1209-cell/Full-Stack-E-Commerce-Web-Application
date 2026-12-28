<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';
$actor = require_admin();
$stats = [
    'products' => (int) one('SELECT COUNT(*) AS total FROM products WHERE is_active = 1')['total'],
    'articles' => (int) one("SELECT COUNT(*) AS total FROM articles WHERE status = 'published'")['total'],
    'orders' => (int) one("SELECT COUNT(*) AS total FROM orders WHERE status = 'pending'")['total'],
    'carts' => (int) one("SELECT COUNT(DISTINCT c.id) AS total FROM carts c JOIN cart_items ci ON ci.cart_id = c.id WHERE c.status = 'active'")['total'],
    'contacts' => (int) one("SELECT COUNT(*) AS total FROM contacts WHERE status = 'unread'")['total'],
    'comments' => (int) one("SELECT COUNT(*) AS total FROM comments WHERE status = 'pending'")['total'],
    'users' => (int) one('SELECT COUNT(*) AS total FROM users')['total'],
];
$recent = run('SELECT order_code, customer_name, total, status, created_at FROM orders ORDER BY id DESC LIMIT 6')->fetchAll();
page_header('Tổng quan quản trị', $actor, 'admin');
?>
<div class="page-heading admin-heading"><div><p class="eyebrow accent">GEARBYTE / BẢNG ĐIỀU KHIỂN</p><h1>Xin chào, <?= e($actor['display_name']) ?></h1><p>Quản lý nội dung cửa hàng và theo dõi hoạt động gần đây.</p></div><a class="button button-primary" href="<?= e(url('../../trang-chu.html')) ?>">Mở trang cửa hàng</a></div>
<div class="stat-grid"><?php foreach ([['Sản phẩm đang bán', $stats['products'], 'products'], ['Bài viết đã đăng', $stats['articles'], 'articles'], ['Đơn chờ xác nhận', $stats['orders'], 'orders'], ['Giỏ hàng đang hoạt động', $stats['carts'], 'carts'], ['Liên hệ chưa đọc', $stats['contacts'], 'contacts'], ['Bình luận chờ duyệt', $stats['comments'], 'comments'], ['Tài khoản thành viên', $stats['users'], 'users']] as $card): ?><a class="stat-card" href="<?= e(url('admin/manage.php?type=' . $card[2])) ?>"><div><span><?= e($card[0]) ?></span><strong><?= (int) $card[1] ?></strong></div></a><?php endforeach; ?></div>
<section class="panel users-panel"><div class="table-title"><div><h2>Đơn hàng gần đây</h2><p>Cập nhật trạng thái và liên hệ khách hàng từ mục quản lý đơn hàng.</p></div><a class="button button-small" href="<?= e(url('admin/manage.php?type=orders')) ?>">Tất cả đơn hàng</a></div><div class="table-scroll"><table class="users-table"><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Tổng tiền</th><th>Trạng thái</th><th>Thời gian</th></tr></thead><tbody><?php foreach ($recent as $order): ?><tr><td><?= e($order['order_code']) ?></td><td><?= e($order['customer_name']) ?></td><td><?= number_format((int) $order['total'], 0, ',', '.') ?>₫</td><td><?= e(['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy'][$order['status']]) ?></td><td><?= e(display_date($order['created_at'], true)) ?></td></tr><?php endforeach; ?><?php if (!$recent): ?><tr><td colspan="5">Chưa có đơn hàng.</td></tr><?php endif; ?></tbody></table></div></section>
<?php page_footer(true); ?>
