<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['ok' => false, 'message' => 'Thao tác không hợp lệ.']);
    exit;
}
try {
    verify_csrf();
    $value = $_POST['product'] ?? '';
    $product = positive_id($value) ? one('SELECT id FROM products WHERE id=?', [(int) $value]) : (is_string($value) && preg_match('/\A[a-z0-9-]{1,180}\z/', $value) ? one('SELECT id FROM products WHERE slug=?', [$value]) : null);
    $quantity = positive_id($_POST['quantity'] ?? null) ?? 0;
    if (!$product) {
        throw new DomainException('Không tìm thấy sản phẩm trong cửa hàng.');
    }
    cart_add((int) $product['id'], $quantity);
    $count = (int) one('SELECT COALESCE(SUM(quantity), 0) AS total FROM cart_items WHERE cart_id = ?', [cart_id()])['total'];
    echo json_encode(['ok' => true, 'message' => 'Đã thêm sản phẩm vào giỏ hàng.', 'count' => $count], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (DomainException $error) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
