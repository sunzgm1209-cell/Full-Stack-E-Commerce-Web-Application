<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$user = current_user();
$keyword = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
$categories = ['keyboard' => 'Bàn phím cơ', 'mouse' => 'Chuột gaming', 'audio' => 'Tai nghe & âm thanh', 'controller' => 'Tay cầm', 'accessory' => 'Phụ kiện setup'];
$conditions = ['is_active = 1'];
$params = [];
if ($keyword !== '') {
    $like = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    $conditions[] = "(name LIKE ? ESCAPE '!' OR sku LIKE ? ESCAPE '!' OR brand LIKE ? ESCAPE '!' OR features LIKE ? ESCAPE '!')";
    $params = [$like, $like, $like, $like];
}
if (isset($categories[$category])) {
    $conditions[] = 'category = ?';
    $params[] = $category;
} else {
    $category = '';
}
$where = implode(' AND ', $conditions);
$total = (int) one('SELECT COUNT(*) AS total FROM products WHERE ' . $where, $params)['total'];
$pages = max(1, (int) ceil($total / 9));
$page = min(safe_page_number($_GET['page'] ?? 1), $pages);
$query = db()->prepare('SELECT * FROM products WHERE ' . $where . ' ORDER BY created_at DESC, id DESC LIMIT 9 OFFSET ?');
foreach ($params as $index => $value) {
    $query->bindValue($index + 1, $value, PDO::PARAM_STR);
}
$query->bindValue(count($params) + 1, ($page - 1) * 9, PDO::PARAM_INT);
$query->execute();
$products = $query->fetchAll();
page_header('Sản phẩm', $user, 'store');
?>
<section class="page-heading"><p class="eyebrow accent">GEARBYTE / CỬA HÀNG</p><h1>Phụ kiện cho góc setup của bạn</h1><p>Tìm kiếm sản phẩm và đặt hàng trực tiếp trên website.</p></section>
<form class="store-toolbar" action="<?= e(url('products.php')) ?>" method="get" role="search"><label class="sr-only" for="product-query">Tìm sản phẩm</label><input id="product-query" type="search" name="q" maxlength="100" value="<?= e($keyword) ?>" placeholder="Tìm tên, mã hoặc thương hiệu"><label class="sr-only" for="product-category">Danh mục</label><select id="product-category" name="category"><option value="">Tất cả danh mục</option><?php foreach ($categories as $key => $label): ?><option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><button class="button button-primary" type="submit">Tìm sản phẩm</button></form>
<?php if (!$products): ?><div class="store-panel"><p>Chưa có sản phẩm phù hợp.</p></div><?php else: ?><div class="store-grid"><?php foreach ($products as $product): ?><article class="store-card"><a href="<?= e(url('product.php?id=' . (int) $product['id'])) ?>"><img src="<?= e(store_image_url($product['image_path'])) ?>" width="480" height="300" alt="<?= e($product['name']) ?>"></a><p class="eyebrow muted"><?= e($product['brand']) ?> · <?= e($categories[$product['category']] ?? $product['category']) ?></p><h2><a href="<?= e(url('product.php?id=' . (int) $product['id'])) ?>"><?= e($product['name']) ?></a></h2><p><?= e($product['features']) ?></p><p class="price"><?= number_format((int) $product['price'], 0, ',', '.') ?>₫</p><p class="small muted"><?= (int) $product['stock'] > 0 ? 'Còn ' . (int) $product['stock'] . ' sản phẩm' : 'Tạm hết hàng' ?></p><?php if ((int) $product['stock'] > 0): ?><form action="<?= e(url('cart-action.php')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><input type="hidden" name="quantity" value="1"><button class="button button-primary" type="submit">Thêm vào giỏ</button></form><?php endif; ?></article><?php endforeach; ?></div><?php endif; ?>
<?= pagination_links('products.php', $page, $pages, ['q' => $keyword, 'category' => $category]) ?>
<?php page_footer(); ?>
