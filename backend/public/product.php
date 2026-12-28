<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$user = current_user();
$id = positive_id($_GET['id'] ?? null);
$slug = is_string($_GET['slug'] ?? null) ? trim($_GET['slug']) : '';
$product = $id ? one('SELECT * FROM products WHERE id = ? AND is_active = 1', [$id]) : (preg_match('/\A[a-z0-9-]{1,180}\z/', $slug) ? one('SELECT * FROM products WHERE slug = ? AND is_active = 1', [$slug]) : null);
if (!$product) {
    abort_page(404, 'Không tìm thấy sản phẩm', 'Sản phẩm có thể đã được ẩn hoặc đường dẫn không hợp lệ.');
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $actor = require_user();
    $content = text_input('content');
    $rating = positive_id($_POST['rating'] ?? null) ?? 0;
    if (mb_strlen($content) < 3 || mb_strlen($content) > 2000 || $rating < 1 || $rating > 5) {
        $errors[] = 'Bình luận cần 3–2.000 ký tự và đánh giá từ 1 đến 5 sao.';
    } else {
        run("INSERT INTO comments (user_id, target_type, target_id, rating, content, status) VALUES (?, 'product', ?, ?, ?, 'pending')", [(int) $actor['id'], (int) $product['id'], $rating, $content]);
        flash('success', 'Bình luận đã gửi và đang chờ quản trị viên duyệt.');
        redirect('product.php?id=' . (int) $product['id'] . '#comments');
    }
}
$comments = run("SELECT c.rating, c.content, c.created_at, u.display_name FROM comments c JOIN users u ON u.id = c.user_id WHERE c.target_type = 'product' AND c.target_id = ? AND c.status = 'approved' ORDER BY c.id DESC LIMIT 20", [(int) $product['id']])->fetchAll();
page_header($product['name'], $user, 'store');
?>
<p class="eyebrow accent"><a href="<?= e(url('products.php')) ?>">Sản phẩm</a> / <?= e($product['brand']) ?></p><section class="store-grid store-grid-detail"><div class="store-panel"><img src="<?= e(store_image_url($product['image_path'])) ?>" width="640" height="420" alt="<?= e($product['name']) ?>"></div><div class="store-panel"><p class="eyebrow muted"><?= e($product['sku']) ?> · Bảo hành <?= (int) $product['warranty'] ?> tháng</p><h1><?= e($product['name']) ?></h1><p class="price"><?= number_format((int) $product['price'], 0, ',', '.') ?>₫</p><p><?= e($product['features']) ?></p><p class="store-body"><?= e($product['description']) ?></p><p>Màu sắc: <?= e($product['color']) ?> · Kết nối: <?= e($product['connection']) ?></p><p><?= (int) $product['stock'] > 0 ? 'Còn ' . (int) $product['stock'] . ' sản phẩm' : 'Tạm hết hàng' ?></p><?php if ((int) $product['stock'] > 0): ?><form class="store-form" action="<?= e(url('cart-action.php')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><label>Số lượng<input name="quantity" type="number" value="1" min="1" max="<?= min(20, (int) $product['stock']) ?>" required></label><button class="button button-primary" type="submit">Thêm vào giỏ hàng</button></form><?php endif; ?></div></section>
<section id="comments" class="store-panel store-section-spaced"><h2>Đánh giá sản phẩm</h2><?php errors_block($errors); ?><?php if ($user): ?><form class="store-form" method="post" action="<?= e(url('product.php?id=' . (int) $product['id'] . '#comments')) ?>"><?= csrf_field() ?><label>Đánh giá<select name="rating" required><option value="5">5 sao</option><option value="4">4 sao</option><option value="3">3 sao</option><option value="2">2 sao</option><option value="1">1 sao</option></select></label><label>Nội dung<textarea name="content" required minlength="3" maxlength="2000"></textarea></label><button class="button button-primary" type="submit">Gửi đánh giá</button></form><?php else: ?><p><a href="<?= e(url('login.php')) ?>">Đăng nhập</a> để viết đánh giá.</p><?php endif; ?><div><?php foreach ($comments as $comment): ?><article class="store-panel store-item-spaced"><strong><?= e($comment['display_name']) ?> · <?= (int) $comment['rating'] ?>/5</strong><p><?= e(display_date($comment['created_at'], true)) ?></p><p class="store-body"><?= e($comment['content']) ?></p></article><?php endforeach; ?><?php if (!$comments): ?><p class="muted">Chưa có đánh giá được duyệt.</p><?php endif; ?></div></section>
<?php page_footer(); ?>
