<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
post_only();
verify_csrf();
$action = text_input('action');
try {
    $cart = cart_id();
    $product_id = positive_id($_POST['product_id'] ?? null);
    if ($action === 'add' && $product_id) {
        $quantity = positive_id($_POST['quantity'] ?? null) ?? 0;
        cart_add($product_id, $quantity);
        flash('success', 'Đã thêm sản phẩm vào giỏ hàng.');
    } elseif (in_array($action, ['set', 'remove'], true) && $product_id) {
        $exists = one('SELECT product_id FROM cart_items WHERE cart_id = ? AND product_id = ?', [$cart, $product_id]);
        if (!$exists) {
            throw new DomainException('Không tìm thấy sản phẩm trong giỏ hàng.');
        }
        if ($action === 'remove') {
            run('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?', [$cart, $product_id]);
        } else {
            $quantity = positive_id($_POST['quantity'] ?? null) ?? 0;
            $product = one('SELECT stock FROM products WHERE id = ?', [$product_id]);
            if ($quantity < 1 || !$product || $quantity > (int) $product['stock']) {
                throw new DomainException('Số lượng không hợp lệ hoặc vượt quá tồn kho.');
            }
            run('UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND product_id = ?', [$quantity, $cart, $product_id]);
        }
    } else {
        throw new DomainException('Thao tác giỏ hàng không hợp lệ.');
    }
} catch (DomainException $error) {
    flash('error', $error->getMessage());
}
redirect('cart.php');
