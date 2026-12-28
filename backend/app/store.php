<?php
declare(strict_types=1);

function setting(string $key, string $fallback = ''): string
{
    $row = one('SELECT setting_value FROM site_settings WHERE setting_key = ?', [$key]);
    return $row ? (string) $row['setting_value'] : $fallback;
}

function store_image_url(string $path): string
{
    if (preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $path)) {
        return url('media.php?file=' . rawurlencode($path));
    }
    $name = preg_match('/\A[a-z0-9-]+\z/', $path) ? $path : 'keyboard';
    return url('../../assets/images/' . $name . '.svg');
}

function store_image_upload(?array $file): ?string
{
    if ($file === null || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (!isset($file['error'], $file['tmp_name'], $file['size']) || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK || !is_string($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('Không nhận được tệp ảnh hợp lệ. Hãy chọn lại ảnh.');
    }
    if ((int) $file['size'] < 1 || (int) $file['size'] > 5 * 1024 * 1024) {
        throw new DomainException('Ảnh phải có dung lượng tối đa 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $dimensions = @getimagesize($file['tmp_name']);
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($types[$mime]) || !$dimensions || ($dimensions['mime'] ?? '') !== $mime) {
        throw new DomainException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP hợp lệ.');
    }
    if ($dimensions[0] < 32 || $dimensions[1] < 32 || $dimensions[0] > 6000 || $dimensions[1] > 6000 || $dimensions[0] * $dimensions[1] > 12000000) {
        throw new DomainException('Ảnh phải có kích thước từ 32 px đến 6000 px mỗi cạnh và không quá 12 triệu điểm ảnh.');
    }
    $directory = $GLOBALS['config']['storage_path'] . '/uploads';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new DomainException('Không tạo được thư mục tải ảnh. Kiểm tra quyền ghi storage/uploads.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) {
        throw new DomainException('Không lưu được ảnh trên máy chủ. Kiểm tra quyền ghi storage/uploads.');
    }
    return $name;
}

function delete_store_image(?string $name): void
{
    if (!$name || !preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $name)) {
        return;
    }
    $path = $GLOBALS['config']['storage_path'] . '/uploads/' . $name;
    if (is_file($path) && !unlink($path)) {
        error_log('Gearbyte: unable to delete uploaded store image.');
    }
}

function slug_value(string $value): string
{
    $value = mb_strtolower($value, 'UTF-8');
    $value = strtr($value, [
        'à' => 'a', 'á' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
        'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
        'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
        'è' => 'e', 'é' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
        'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
        'ì' => 'i', 'í' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
        'ò' => 'o', 'ó' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
        'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
        'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
        'ù' => 'u', 'ú' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
        'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
        'ỳ' => 'y', 'ý' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
        'đ' => 'd',
    ]);
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    $slug = strtolower(trim((string) $ascii));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-') ?: 'muc-noi-dung';
}

function safe_page_number($value): int
{
    return max(1, min(100000, (int) (positive_id($value) ?? 1)));
}

function cart_id(): int
{
    $token = $_SESSION['cart_token'] ?? null;
    if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        $token = bin2hex(random_bytes(32));
        $_SESSION['cart_token'] = $token;
    }
    $user = current_user();
    run('INSERT INTO carts (cart_token, user_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE user_id = COALESCE(VALUES(user_id), user_id)', [$token, $user ? (int) $user['id'] : null]);
    return (int) one('SELECT id FROM carts WHERE cart_token = ?', [$token])['id'];
}

function cart_rows(): array
{
    return run('SELECT ci.product_id, ci.quantity, p.name, p.sku, p.price, p.stock, p.image_path, p.is_active FROM cart_items ci JOIN products p ON p.id = ci.product_id WHERE ci.cart_id = ? ORDER BY p.name', [cart_id()])->fetchAll();
}

function cart_add(int $product_id, int $quantity): void
{
    if ($quantity < 1 || $quantity > 20) {
        throw new DomainException('Số lượng mỗi sản phẩm phải từ 1 đến 20.');
    }
    transaction(function () use ($product_id, $quantity): void {
        $product = one('SELECT id, stock, is_active FROM products WHERE id = ? FOR UPDATE', [$product_id]);
        if (!$product || !(int) $product['is_active'] || (int) $product['stock'] < 1) {
            throw new DomainException('Sản phẩm hiện không có sẵn.');
        }
        $id = cart_id();
        $existing = one('SELECT quantity FROM cart_items WHERE cart_id = ? AND product_id = ? FOR UPDATE', [$id, $product_id]);
        $total = $quantity + (int) ($existing['quantity'] ?? 0);
        if ($total > (int) $product['stock']) {
            throw new DomainException('Số lượng vượt quá tồn kho hiện tại.');
        }
        run('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)', [$id, $product_id, $total]);
        run("UPDATE carts SET status = 'active', updated_at = UTC_TIMESTAMP() WHERE id = ?", [$id]);
    });
}

function pagination_links(string $path, int $page, int $pages, array $params = []): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="pagination" aria-label="Phân trang">';
    for ($number = 1; $number <= $pages; $number++) {
        $query = http_build_query(array_merge($params, ['page' => $number]));
        $html .= '<a href="' . e(url($path . '?' . $query)) . '"' . ($number === $page ? ' aria-current="page"' : '') . '>' . $number . '</a>';
    }
    return $html . '</nav>';
}
