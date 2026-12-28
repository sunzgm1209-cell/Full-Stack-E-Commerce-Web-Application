<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
set_exception_handler(static function (Throwable $error): void {
    error_log('Gearbyte home feed: ' . get_class($error) . ': ' . $error->getMessage());
    http_response_code(503);
    echo json_encode(['ok' => false, 'message' => 'Không thể tải nội dung cửa hàng lúc này.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
});

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['ok' => false, 'message' => 'Phương thức không được hỗ trợ.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$categories = [
    'keyboard' => 'Bàn phím cơ',
    'mouse' => 'Chuột gaming',
    'audio' => 'Tai nghe & âm thanh',
    'controller' => 'Tay cầm',
    'accessory' => 'Phụ kiện setup',
];
$products = run("SELECT id, name, brand, category, price, old_price, stock, features, badge, image_path FROM products WHERE is_active = 1 ORDER BY (badge <> '') DESC, created_at DESC, id DESC LIMIT 4")->fetchAll();
$articles = run("SELECT title, slug, excerpt, image_path, published_at FROM articles WHERE status = 'published' ORDER BY published_at DESC, id DESC LIMIT 3")->fetchAll();

$product_items = array_map(static function (array $product) use ($categories): array {
    return [
        'id' => (int) $product['id'],
        'name' => $product['name'],
        'brand' => $product['brand'],
        'category' => $categories[$product['category']] ?? $product['category'],
        'price' => (int) $product['price'],
        'oldPrice' => (int) $product['old_price'],
        'stock' => (int) $product['stock'],
        'features' => $product['features'],
        'badge' => $product['badge'],
        'image' => store_image_url($product['image_path']),
        'url' => url('product.php?id=' . (int) $product['id']),
    ];
}, $products);

$article_items = array_map(static function (array $article): array {
    return [
        'title' => $article['title'],
        'excerpt' => $article['excerpt'],
        'published' => display_date($article['published_at']),
        'image' => store_image_url($article['image_path']),
        'url' => url('article.php?slug=' . rawurlencode($article['slug'])),
    ];
}, $articles);

echo json_encode([
    'ok' => true,
    'aboutIntro' => mb_substr(setting('about_intro', 'Phụ kiện công nghệ và gaming cho góc setup của bạn.'), 0, 240),
    'contactPhone' => setting('contact_phone'),
    'contactPhoneHref' => preg_replace('/[^0-9+]/', '', setting('contact_phone')),
    'contactAddress' => setting('contact_address'),
    'products' => $product_items,
    'articles' => $article_items,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
