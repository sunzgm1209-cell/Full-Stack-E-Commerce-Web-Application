<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$user = require_user();
$orders = run('SELECT * FROM orders WHERE user_id = ? OR email = ? ORDER BY id DESC LIMIT 50', [(int) $user['id'], $user['email']])->fetchAll();
page_header('Đơn hàng của tôi', $user);
?>
<section class="page-heading"><p class="eyebrow accent">TÀI KHOẢN / ĐƠN HÀNG</p><h1>Đơn hàng của tôi</h1><p>Theo dõi tình trạng các đơn hàng đã đặt.</p></section>
<?php if (!$orders): ?><div class="store-panel"><p>Bạn chưa có đơn hàng nào.</p><a class="button button-primary" href="<?= e(url('products.php')) ?>">Mua sắm ngay</a></div><?php else: ?><div class="store-table-wrap store-panel"><table class="store-table"><thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th>Sản phẩm</th></tr></thead><tbody><?php foreach ($orders as $order): ?><tr><td><?= e($order['order_code']) ?></td><td><?= e(display_date($order['created_at'], true)) ?></td><td><?= number_format((int) $order['total'], 0, ',', '.') ?>₫</td><td><?= e(['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy'][$order['status']]) ?></td><td><?php $lines = run('SELECT product_name, quantity FROM order_items WHERE order_id = ?', [$order['id']])->fetchAll(); foreach ($lines as $line): ?><div><?= e($line['product_name']) ?> × <?= (int) $line['quantity'] ?></div><?php endforeach; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php page_footer(); ?>
