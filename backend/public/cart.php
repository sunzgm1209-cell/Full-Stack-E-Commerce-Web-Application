<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$user = current_user();
$errors = [];
$name = $user['display_name'] ?? '';
$email = $user['email'] ?? '';
$phone = $user['phone'] ?? '';
$address = $user['address'] ?? '';
$note = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = text_input('customer_name');
    $email = mb_strtolower(text_input('email'));
    $phone = text_input('phone');
    $address = text_input('address');
    $note = text_input('note');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors[] = 'Họ tên phải có từ 2 đến 100 ký tự.';
    }
    if (mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email nhận hàng không hợp lệ.';
    }
    if (!preg_match('/\A(?:0[35789][0-9]{8}|\+84[35789][0-9]{8})\z/', $phone)) {
        $errors[] = 'Số điện thoại không hợp lệ.';
    }
    if (mb_strlen($address) < 10 || mb_strlen($address) > 255) {
        $errors[] = 'Địa chỉ nhận hàng cần từ 10 đến 255 ký tự.';
    }
    if (mb_strlen($note) > 500) {
        $errors[] = 'Ghi chú tối đa 500 ký tự.';
    }
    if (!$errors) {
        try {
            $order_id = transaction(function () use ($name, $email, $phone, $address, $note, $user): int {
                $cart = cart_id();
                $items = run('SELECT ci.product_id, ci.quantity, p.name, p.sku, p.price, p.stock, p.image_path, p.is_active FROM cart_items ci JOIN products p ON p.id = ci.product_id WHERE ci.cart_id = ? FOR UPDATE', [$cart])->fetchAll();
                if (!$items) {
                    throw new DomainException('Giỏ hàng đang trống.');
                }
                $subtotal = 0;
                foreach ($items as $item) {
                    if (!(int) $item['is_active'] || (int) $item['stock'] < (int) $item['quantity']) {
                        throw new DomainException('Sản phẩm đã thay đổi hoặc không đủ tồn kho. Hãy kiểm tra lại giỏ hàng.');
                    }
                    $subtotal += (int) $item['price'] * (int) $item['quantity'];
                }
                $shipping = $subtotal >= 1500000 ? 0 : 30000;
                $code = 'GB-' . gmdate('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                run('INSERT INTO orders (order_code, user_id, customer_name, email, phone, address, note, subtotal, shipping_fee, total, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$code, $user ? (int) $user['id'] : null, $name, $email, $phone, $address, $note, $subtotal, $shipping, $subtotal + $shipping, 'pending']);
                $order_id = (int) db()->lastInsertId();
                foreach ($items as $item) {
                    run('INSERT INTO order_items (order_id, product_id, product_name, sku, image_path, unit_price, quantity) VALUES (?, ?, ?, ?, ?, ?, ?)', [$order_id, $item['product_id'], $item['name'], $item['sku'], $item['image_path'], $item['price'], $item['quantity']]);
                    run('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?', [$item['quantity'], $item['product_id'], $item['quantity']]);
                }
                run('DELETE FROM cart_items WHERE cart_id = ?', [$cart]);
                run("UPDATE carts SET status = 'converted', customer_name = ?, customer_email = ?, customer_phone = ?, customer_address = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?", [$name, $email, $phone, $address, $cart]);
                return $order_id;
            });
            flash('success', 'Đã tạo đơn hàng. Mã đơn: #' . $order_id . '. Quản trị viên sẽ sớm xác nhận.');
            redirect('orders.php');
        } catch (DomainException $error) {
            $errors[] = $error->getMessage();
        }
    }
}
$items = cart_rows();
$subtotal = 0;
foreach ($items as $item) {
    $subtotal += (int) $item['price'] * (int) $item['quantity'];
}
$shipping = $subtotal >= 1500000 ? 0 : ($subtotal > 0 ? 30000 : 0);
page_header('Giỏ hàng', $user, 'store');
?>
<section class="page-heading"><p class="eyebrow accent">GEARBYTE / THANH TOÁN</p><h1>Giỏ hàng</h1><p>Đơn hàng được lưu vào cơ sở dữ liệu để quản trị viên xác nhận.</p></section>
<?php errors_block($errors); ?>
<?php if (!$items): ?><div class="store-panel"><h2>Giỏ hàng đang trống</h2><p>Hãy chọn sản phẩm bạn yêu thích.</p><a class="button button-primary" href="<?= e(url('products.php')) ?>">Khám phá sản phẩm</a></div><?php else: ?>
<div class="store-panel store-table-wrap"><table class="store-table"><thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Tạm tính</th><th></th></tr></thead><tbody><?php foreach ($items as $item): ?><tr><td><a href="<?= e(url('product.php?id=' . (int) $item['product_id'])) ?>"><?= e($item['name']) ?></a><br><span class="small muted"><?= e($item['sku']) ?></span></td><td><?= number_format((int) $item['price'], 0, ',', '.') ?>₫</td><td><form class="store-toolbar" action="<?= e(url('cart-action.php')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="set"><input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>"><label class="sr-only" for="qty-<?= (int) $item['product_id'] ?>">Số lượng</label><input id="qty-<?= (int) $item['product_id'] ?>" name="quantity" type="number" min="1" max="<?= min(20, (int) $item['stock']) ?>" value="<?= (int) $item['quantity'] ?>"><button class="button button-small" type="submit">Cập nhật</button></form></td><td><?= number_format((int) $item['price'] * (int) $item['quantity'], 0, ',', '.') ?>₫</td><td><form action="<?= e(url('cart-action.php')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>"><button class="text-button danger-text" type="submit">Xóa</button></form></td></tr><?php endforeach; ?></tbody></table></div>
<div class="store-grid store-grid-checkout"><section class="store-panel"><h2>Tóm tắt đơn hàng</h2><p>Tạm tính: <strong><?= number_format($subtotal, 0, ',', '.') ?>₫</strong></p><p>Phí giao hàng: <strong><?= $shipping ? number_format($shipping, 0, ',', '.') . '₫' : 'Miễn phí' ?></strong></p><h2>Tổng cộng: <?= number_format($subtotal + $shipping, 0, ',', '.') ?>₫</h2><p class="small muted">Miễn phí vận chuyển từ 1.500.000₫.</p></section><form class="store-form" method="post" action="<?= e(url('cart.php')) ?>"><?= csrf_field() ?><h2>Thông tin nhận hàng</h2><label>Họ và tên<input name="customer_name" required minlength="2" maxlength="100" value="<?= e($name) ?>"></label><label>Email<input name="email" type="email" required maxlength="190" value="<?= e($email) ?>"></label><label>Số điện thoại<input name="phone" type="tel" required pattern="(?:0[35789][0-9]{8}|\+84[35789][0-9]{8})" value="<?= e($phone) ?>"></label><label>Địa chỉ nhận hàng<textarea name="address" required minlength="10" maxlength="255"><?= e($address) ?></textarea></label><label>Ghi chú<textarea name="note" maxlength="500"><?= e($note) ?></textarea></label><button class="button button-primary" type="submit">Xác nhận đặt hàng</button><small>Thanh toán khi nhận hàng · Website demo học tập</small></form></div><?php endif; ?>
<?php page_footer(); ?>
