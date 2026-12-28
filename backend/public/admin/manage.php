<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';
$actor = require_admin();
$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : 'products';
$labels = ['products' => 'Sản phẩm', 'articles' => 'Tin tức', 'faqs' => 'Hỏi / đáp', 'faq-categories' => 'Danh mục hỏi đáp', 'contacts' => 'Liên hệ khách hàng', 'carts' => 'Giỏ hàng', 'orders' => 'Đơn hàng', 'comments' => 'Bình luận', 'settings' => 'Thông tin website'];
if (!isset($labels[$type])) {
    abort_page(404, 'Không tìm thấy mục quản lý', 'Loại dữ liệu không hợp lệ.');
}
$errors = [];
$edit_id = positive_id($_GET['edit'] ?? null);
$current = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_only();
    verify_csrf();
    $action = text_input('action');
    $id = positive_id($_POST['id'] ?? null);
    try {
        if ($action === 'save' && $type === 'products') {
            $name = text_input('name');
            $sku = strtoupper(text_input('sku'));
            $category = text_input('category');
            $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_INT);
            $old_price = filter_var($_POST['old_price'] ?? '0', FILTER_VALIDATE_INT);
            $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
            $warranty = filter_var($_POST['warranty'] ?? '12', FILTER_VALIDATE_INT);
            if (mb_strlen($name) < 3 || mb_strlen($name) > 160 || !preg_match('/\A[A-Z0-9-]{2,40}\z/', $sku) || !in_array($category, ['keyboard', 'mouse', 'audio', 'controller', 'accessory'], true) || $price === false || $price < 1000 || $price > 100000000 || $old_price === false || $old_price < 0 || $old_price > 100000000 || $stock === false || $stock < 0 || $stock > 100000 || $warranty === false || $warranty < 0 || $warranty > 60 || mb_strlen(text_input('description')) < 10) {
                throw new DomainException('Kiểm tra tên, mã SKU, danh mục, giá, tồn kho, bảo hành và mô tả sản phẩm.');
            }
            $old = $id ? one('SELECT image_path FROM products WHERE id = ?', [$id]) : null;
            if ($id && !$old) {
                throw new DomainException('Không tìm thấy sản phẩm cần sửa.');
            }
            $image = store_image_upload($_FILES['image'] ?? null) ?: ($old['image_path'] ?? 'keyboard');
            $data = [$name, slug_value($name) . '-' . slug_value($sku), $sku, text_input('brand'), $category, $price, $old_price, $stock, text_input('features'), text_input('color'), text_input('connection'), text_input('badge'), $warranty, text_input('description'), $image, isset($_POST['is_active']) ? 1 : 0];
            if ($id) {
                run('UPDATE products SET name=?, slug=?, sku=?, brand=?, category=?, price=?, old_price=?, stock=?, features=?, color=?, connection=?, badge=?, warranty=?, description=?, image_path=?, is_active=? WHERE id=?', array_merge($data, [$id]));
                if ($image !== $old['image_path']) {
                    delete_store_image($old['image_path']);
                }
            } else {
                run('INSERT INTO products (name, slug, sku, brand, category, price, old_price, stock, features, color, connection, badge, warranty, description, image_path, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $data);
            }
        } elseif ($action === 'save' && $type === 'articles') {
            $title = text_input('title');
            $body = text_input('body');
            $status = text_input('status');
            if (mb_strlen($title) < 5 || mb_strlen($title) > 180 || mb_strlen($body) < 30 || !in_array($status, ['draft', 'published'], true)) {
                throw new DomainException('Tiêu đề cần 5–180 ký tự, nội dung ít nhất 30 ký tự và trạng thái hợp lệ.');
            }
            $old = $id ? one('SELECT image_path FROM articles WHERE id = ?', [$id]) : null;
            if ($id && !$old) {
                throw new DomainException('Không tìm thấy bài viết cần sửa.');
            }
            $image = store_image_upload($_FILES['image'] ?? null) ?: ($old['image_path'] ?? 'news-1');
            $slug = slug_value($title) . '-' . bin2hex(random_bytes(3));
            $published_at = $status === 'published' ? gmdate('Y-m-d H:i:s') : null;
            $data = [$title, $slug, text_input('excerpt'), $body, text_input('keywords'), text_input('meta_title'), text_input('meta_description'), $image, $status, (int) $actor['id'], $published_at];
            if ($id) {
                run('UPDATE articles SET title=?, slug=?, excerpt=?, body=?, keywords=?, meta_title=?, meta_description=?, image_path=?, status=?, author_id=?, published_at=? WHERE id=?', array_merge($data, [$id]));
                if ($image !== $old['image_path']) {
                    delete_store_image($old['image_path']);
                }
            } else {
                run('INSERT INTO articles (title, slug, excerpt, body, keywords, meta_title, meta_description, image_path, status, author_id, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $data);
            }
        } elseif ($action === 'save' && $type === 'faqs') {
            $category_id = positive_id($_POST['category_id'] ?? null);
            $question = text_input('question');
            $answer = text_input('answer');
            $status = text_input('status');
            $sort_order = filter_var($_POST['sort_order'] ?? '0', FILTER_VALIDATE_INT);
            if (!$category_id || !one('SELECT id FROM faq_categories WHERE id = ?', [$category_id]) || mb_strlen($question) < 8 || mb_strlen($question) > 255 || ($status === 'published' && $answer === '') || !in_array($status, ['draft', 'published'], true) || $sort_order === false) {
                throw new DomainException('Chọn danh mục, nhập câu hỏi hợp lệ và nhập câu trả lời trước khi đăng.');
            }
            if ($id) {
                run('UPDATE faqs SET category_id=?, question=?, answer=?, status=?, sort_order=? WHERE id=?', [$category_id, $question, $answer, $status, $sort_order, $id]);
            } else {
                run('INSERT INTO faqs (category_id, question, answer, status, sort_order) VALUES (?, ?, ?, ?, ?)', [$category_id, $question, $answer, $status, $sort_order]);
            }
        } elseif ($action === 'save' && $type === 'faq-categories') {
            $name = text_input('name');
            $sort_order = filter_var($_POST['sort_order'] ?? '0', FILTER_VALIDATE_INT);
            if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || $sort_order === false) {
                throw new DomainException('Tên danh mục cần 2–100 ký tự và thứ tự phải là số nguyên.');
            }
            if ($id) {
                run('UPDATE faq_categories SET name=?, sort_order=? WHERE id=?', [$name, $sort_order, $id]);
            } else {
                run('INSERT INTO faq_categories (name, sort_order) VALUES (?, ?)', [$name, $sort_order]);
            }
        } elseif ($action === 'save' && $type === 'settings') {
            $settings = [
                'company_name' => text_input('company_name'),
                'contact_email' => mb_strtolower(text_input('contact_email')),
                'contact_phone' => text_input('contact_phone'),
                'contact_address' => text_input('contact_address'),
                'about_intro' => text_input('about_intro'),
            ];
            if (mb_strlen($settings['company_name']) < 2 || mb_strlen($settings['company_name']) > 80 || !filter_var($settings['contact_email'], FILTER_VALIDATE_EMAIL) || mb_strlen($settings['contact_phone']) > 20 || mb_strlen($settings['contact_address']) > 255 || mb_strlen($settings['about_intro']) > 2000) {
                throw new DomainException('Kiểm tra tên website, email, số điện thoại, địa chỉ và nội dung giới thiệu.');
            }
            foreach ($settings as $key => $value) {
                run('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', [$key, $value]);
            }
            $old_image = setting('about_image');
            $new_image = store_image_upload($_FILES['about_image'] ?? null);
            if ($new_image !== null) {
                run('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', ['about_image', $new_image]);
                delete_store_image($old_image);
            }
        } elseif ($action === 'status' && $type === 'contacts' && $id) {
            $status = text_input('status');
            $reply = text_input('reply');
            if (!in_array($status, ['unread', 'read', 'replied'], true) || ($status === 'replied' && $reply === '')) {
                throw new DomainException('Chọn trạng thái hợp lệ; cần có nội dung phản hồi trước khi đánh dấu đã phản hồi.');
            }
            run('UPDATE contacts SET status=?, reply=? WHERE id=?', [$status, $reply ?: null, $id]);
        } elseif ($action === 'status' && $type === 'orders' && $id) {
            $status = text_input('status');
            if (!in_array($status, ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'], true)) {
                throw new DomainException('Trạng thái đơn hàng không hợp lệ.');
            }
            run('UPDATE orders SET status=? WHERE id=?', [$status, $id]);
        } elseif ($action === 'status' && $type === 'carts' && $id) {
            $status = text_input('status');
            if (!in_array($status, ['active', 'contacted', 'converted', 'abandoned'], true)) {
                throw new DomainException('Trạng thái giỏ hàng không hợp lệ.');
            }
            run('UPDATE carts SET status=? WHERE id=?', [$status, $id]);
        } elseif ($action === 'status' && $type === 'comments' && $id) {
            $status = text_input('status');
            if (!in_array($status, ['pending', 'approved', 'hidden'], true)) {
                throw new DomainException('Trạng thái bình luận không hợp lệ.');
            }
            run('UPDATE comments SET status=? WHERE id=?', [$status, $id]);
        } elseif ($action === 'delete' && $id && in_array($type, ['products', 'articles', 'faqs', 'faq-categories', 'contacts', 'comments'], true)) {
            $table = ['products' => 'products', 'articles' => 'articles', 'faqs' => 'faqs', 'faq-categories' => 'faq_categories', 'contacts' => 'contacts', 'comments' => 'comments'][$type];
            $image = in_array($type, ['products', 'articles'], true) ? one('SELECT image_path FROM ' . $table . ' WHERE id=?', [$id]) : null;
            run('DELETE FROM ' . $table . ' WHERE id=?', [$id]);
            if ($image) {
                delete_store_image($image['image_path']);
            }
        } else {
            throw new DomainException('Thao tác không hợp lệ.');
        }
        flash('success', $action === 'delete' ? 'Đã xóa dữ liệu.' : 'Đã lưu thay đổi.');
        redirect('admin/manage.php?type=' . rawurlencode($type));
    } catch (DomainException $error) {
        $errors[] = $error->getMessage();
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') {
            $errors[] = $type === 'products' ? 'Mã SKU hoặc đường dẫn sản phẩm đã tồn tại.' : 'Dữ liệu bị trùng hoặc đang được sử dụng.';
        } else {
            throw $error;
        }
    }
}

$categories = run('SELECT id, name FROM faq_categories ORDER BY sort_order, name')->fetchAll();
if ($edit_id) {
    $queries = [
        'products' => 'SELECT * FROM products WHERE id=?',
        'articles' => 'SELECT * FROM articles WHERE id=?',
        'faqs' => 'SELECT * FROM faqs WHERE id=?',
        'faq-categories' => 'SELECT * FROM faq_categories WHERE id=?',
    ];
    if (isset($queries[$type])) {
        $current = one($queries[$type], [$edit_id]);
        if (!$current) {
            abort_page(404, 'Không tìm thấy dữ liệu', 'Mục cần sửa không tồn tại.');
        }
    }
}
$keyword = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$page = safe_page_number($_GET['page'] ?? 1);
$page_size = 10;
$search = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
$row_queries = [
    'products' => ["SELECT id,name,sku,category,price,stock,is_active,updated_at FROM products WHERE name LIKE ? ESCAPE '!' OR sku LIKE ? ESCAPE '!' ORDER BY id DESC", [$search, $search]],
    'articles' => ["SELECT id,title,slug,status,published_at FROM articles WHERE title LIKE ? ESCAPE '!' OR keywords LIKE ? ESCAPE '!' ORDER BY id DESC", [$search, $search]],
    'faqs' => ["SELECT f.id,f.question,f.status,c.name AS category FROM faqs f JOIN faq_categories c ON c.id=f.category_id WHERE f.question LIKE ? ESCAPE '!' ORDER BY f.id DESC", [$search]],
    'faq-categories' => ["SELECT c.id,c.name,c.sort_order,COUNT(f.id) AS faq_count FROM faq_categories c LEFT JOIN faqs f ON f.category_id=c.id WHERE c.name LIKE ? ESCAPE '!' GROUP BY c.id ORDER BY c.sort_order,c.name", [$search]],
    'contacts' => ["SELECT id,display_name,email,phone,subject,status,created_at FROM contacts WHERE display_name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!' OR subject LIKE ? ESCAPE '!' ORDER BY id DESC", [$search, $search, $search]],
    'carts' => ["SELECT c.id,c.cart_token,c.customer_name,c.customer_email,c.customer_phone,c.status,c.updated_at,(SELECT COUNT(*) FROM cart_items ci WHERE ci.cart_id=c.id) AS item_count FROM carts c WHERE c.customer_name LIKE ? ESCAPE '!' OR c.customer_email LIKE ? ESCAPE '!' OR c.customer_phone LIKE ? ESCAPE '!' ORDER BY c.updated_at DESC", [$search, $search, $search]],
    'orders' => ["SELECT id,order_code,customer_name,email,phone,total,status,created_at FROM orders WHERE order_code LIKE ? ESCAPE '!' OR customer_name LIKE ? ESCAPE '!' ORDER BY id DESC", [$search, $search]],
    'comments' => ["SELECT c.id,c.target_type,c.target_id,c.content,c.status,c.created_at,u.display_name FROM comments c JOIN users u ON u.id=c.user_id WHERE c.content LIKE ? ESCAPE '!' OR u.display_name LIKE ? ESCAPE '!' ORDER BY c.id DESC", [$search, $search]],
];
$rows = [];
$total = 0;
$pages = 1;
if (isset($row_queries[$type])) {
    [$sql, $params] = $row_queries[$type];
    $count_sql = preg_replace('/^SELECT .*? FROM /', 'SELECT COUNT(*) AS total FROM ', $sql, 1);
    if ($type === 'faq-categories') {
        $count_sql = "SELECT COUNT(*) AS total FROM faq_categories WHERE name LIKE ? ESCAPE '!'";
        $params = [$search];
    }
    if ($type === 'faqs') {
        $count_sql = "SELECT COUNT(*) AS total FROM faqs f JOIN faq_categories c ON c.id=f.category_id WHERE f.question LIKE ? ESCAPE '!'";
    }
    if ($type === 'comments') {
        $count_sql = "SELECT COUNT(*) AS total FROM comments c JOIN users u ON u.id=c.user_id WHERE c.content LIKE ? ESCAPE '!' OR u.display_name LIKE ? ESCAPE '!'";
    }
    if ($type === 'carts') {
        $count_sql = "SELECT COUNT(*) AS total FROM carts WHERE customer_name LIKE ? ESCAPE '!' OR customer_email LIKE ? ESCAPE '!' OR customer_phone LIKE ? ESCAPE '!'";
    }
    $total = (int) one($count_sql, $params)['total'];
    $pages = max(1, (int) ceil($total / $page_size));
    $page = min($page, $pages);
    $query = db()->prepare($sql . ' LIMIT ? OFFSET ?');
    foreach ($params as $index => $value) {
        $query->bindValue($index + 1, $value, PDO::PARAM_STR);
    }
    $query->bindValue(count($params) + 1, $page_size, PDO::PARAM_INT);
    $query->bindValue(count($params) + 2, ($page - 1) * $page_size, PDO::PARAM_INT);
    $query->execute();
    $rows = $query->fetchAll();
}
$is_form = in_array($type, ['products', 'articles', 'faqs', 'faq-categories', 'settings'], true);
page_header($labels[$type], $actor, 'admin');
?>
<nav class="breadcrumb" aria-label="Đường dẫn"><a href="<?= e(url('admin/index.php')) ?>">Tổng quan</a><span aria-hidden="true">/</span><span aria-current="page"><?= e($labels[$type]) ?></span></nav><div class="page-heading admin-heading"><div><p class="eyebrow accent">QUẢN LÝ NỘI DUNG</p><h1><?= e($labels[$type]) ?></h1><p>Tìm kiếm, cập nhật và quản lý dữ liệu trong cơ sở dữ liệu.</p></div><?php if ($type === 'faqs'): ?><a class="button" href="<?= e(url('admin/manage.php?type=faq-categories')) ?>">Quản lý danh mục FAQ</a><?php endif; ?></div>
<?php errors_block($errors); ?>
<?php if ($is_form): ?><section class="panel users-panel"><div class="table-title"><div><h2><?= $type === 'settings' ? 'Thông tin doanh nghiệp' : ($current ? 'Chỉnh sửa ' . e($labels[$type]) : 'Thêm ' . e($labels[$type])) ?></h2><p><?= $type === 'settings' ? 'Các nội dung này hiển thị trên trang giới thiệu và liên hệ.' : 'Dữ liệu được kiểm tra lại phía máy chủ trước khi lưu.' ?></p></div></div>
<form class="store-form" method="post" enctype="multipart/form-data" action="<?= e(url('admin/manage.php?type=' . rawurlencode($type) . ($edit_id ? '&edit=' . $edit_id : ''))) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="save"><?php if ($edit_id): ?><input type="hidden" name="id" value="<?= $edit_id ?>"><?php endif; ?>
<?php if ($type === 'products'): ?>
<label>Tên sản phẩm<input name="name" required minlength="3" maxlength="160" value="<?= e($current['name'] ?? '') ?>"></label><label>Mã SKU<input name="sku" required pattern="(?:[A-Za-z0-9]|-){2,40}" maxlength="40" value="<?= e($current['sku'] ?? '') ?>"></label><label>Thương hiệu<input name="brand" maxlength="80" value="<?= e($current['brand'] ?? '') ?>"></label><label>Danh mục<select name="category" required><?php foreach (['keyboard' => 'Bàn phím cơ', 'mouse' => 'Chuột gaming', 'audio' => 'Tai nghe & âm thanh', 'controller' => 'Tay cầm', 'accessory' => 'Phụ kiện setup'] as $key => $label): ?><option value="<?= e($key) ?>" <?= ($current['category'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label><div class="form-grid"><label>Giá bán (đ)<input type="number" name="price" min="1000" max="100000000" required value="<?= e($current['price'] ?? '') ?>"></label><label>Giá cũ (đ)<input type="number" name="old_price" min="0" max="100000000" value="<?= e($current['old_price'] ?? '0') ?>"></label><label>Tồn kho<input type="number" name="stock" min="0" max="100000" required value="<?= e($current['stock'] ?? '0') ?>"></label><label>Bảo hành (tháng)<input type="number" name="warranty" min="0" max="60" value="<?= e($current['warranty'] ?? '12') ?>"></label></div><label>Đặc điểm<input name="features" maxlength="255" value="<?= e($current['features'] ?? '') ?>"></label><label>Màu sắc<input name="color" maxlength="100" value="<?= e($current['color'] ?? '') ?>"></label><label>Kết nối<input name="connection" maxlength="120" value="<?= e($current['connection'] ?? '') ?>"></label><label>Nhãn hiển thị<input name="badge" maxlength="40" value="<?= e($current['badge'] ?? '') ?>"></label><label>Mô tả<textarea name="description" required minlength="10"><?= e($current['description'] ?? '') ?></textarea></label><label>Ảnh sản phẩm (JPG, PNG, WebP · tối đa 5 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label><label><span><input type="checkbox" name="is_active" value="1" <?= !isset($current['is_active']) || (int) $current['is_active'] ? 'checked' : '' ?>> Đang hiển thị trên cửa hàng</span></label>
<?php elseif ($type === 'articles'): ?>
<label>Tiêu đề<input name="title" required minlength="5" maxlength="180" value="<?= e($current['title'] ?? '') ?>"></label><label>Mô tả ngắn<textarea name="excerpt" maxlength="500"><?= e($current['excerpt'] ?? '') ?></textarea></label><label>Nội dung bài viết<textarea name="body" required minlength="30"><?= e($current['body'] ?? '') ?></textarea></label><label>Từ khóa SEO<input name="keywords" maxlength="255" value="<?= e($current['keywords'] ?? '') ?>"></label><label>Tiêu đề SEO<input name="meta_title" maxlength="180" value="<?= e($current['meta_title'] ?? '') ?>"></label><label>Mô tả SEO<input name="meta_description" maxlength="255" value="<?= e($current['meta_description'] ?? '') ?>"></label><label>Ảnh bìa (JPG, PNG, WebP · tối đa 5 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label><label>Trạng thái<select name="status"><option value="draft" <?= ($current['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Bản nháp</option><option value="published" <?= ($current['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Đã đăng</option></select></label>
<?php elseif ($type === 'faqs'): ?>
<label>Danh mục<select name="category_id" required><option value="">Chọn danh mục</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) ($current['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label><label>Câu hỏi<input name="question" required minlength="8" maxlength="255" value="<?= e($current['question'] ?? '') ?>"></label><label>Câu trả lời<textarea name="answer" maxlength="10000"><?= e($current['answer'] ?? '') ?></textarea></label><label>Trạng thái<select name="status"><option value="draft" <?= ($current['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Bản nháp</option><option value="published" <?= ($current['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Hiển thị</option></select></label><label>Thứ tự<input type="number" name="sort_order" value="<?= e($current['sort_order'] ?? '0') ?>"></label>
<?php elseif ($type === 'faq-categories'): ?>
<label>Tên danh mục<input name="name" required minlength="2" maxlength="100" value="<?= e($current['name'] ?? '') ?>"></label><label>Thứ tự hiển thị<input type="number" name="sort_order" value="<?= e($current['sort_order'] ?? '0') ?>"></label>
<?php else: ?>
<label>Tên website<input name="company_name" required minlength="2" maxlength="80" value="<?= e(setting('company_name', 'Gearbyte')) ?>"></label><label>Email liên hệ<input name="contact_email" type="email" required maxlength="190" value="<?= e(setting('contact_email', 'hello@gearbyte.test')) ?>"></label><label>Số điện thoại<input name="contact_phone" maxlength="20" value="<?= e(setting('contact_phone', '028 7300 2026')) ?>"></label><label>Địa chỉ<textarea name="contact_address" maxlength="255"><?= e(setting('contact_address', '268 Lý Thường Kiệt, Quận 10, TP. Hồ Chí Minh')) ?></textarea></label><label>Giới thiệu<textarea name="about_intro" maxlength="2000"><?= e(setting('about_intro')) ?></textarea></label><label>Ảnh giới thiệu (JPG, PNG, WebP · tối đa 5 MB)<input type="file" name="about_image" accept="image/jpeg,image/png,image/webp"></label>
<?php endif; ?>
<div class="form-actions"><button class="button button-primary" type="submit">Lưu thay đổi</button><?php if ($edit_id): ?><a class="button" href="<?= e(url('admin/manage.php?type=' . rawurlencode($type))) ?>">Hủy sửa</a><?php endif; ?></div></form></section><?php endif; ?>
<?php if (isset($row_queries[$type])): ?><section class="panel users-panel section-spaced"><div class="table-title"><div><h2>Danh sách <?= e(mb_strtolower($labels[$type])) ?></h2><p><?= (int) $total ?> mục · Tìm kiếm và phân trang được xử lý ở máy chủ.</p></div></div><form class="store-toolbar" action="<?= e(url('admin/manage.php')) ?>" method="get"><input type="hidden" name="type" value="<?= e($type) ?>"><label class="sr-only" for="manage-search">Từ khóa</label><input id="manage-search" type="search" name="q" maxlength="100" value="<?= e($keyword) ?>" placeholder="Tìm kiếm"><button class="button button-primary" type="submit">Tìm</button></form>
<div class="store-table-wrap"><table class="store-table"><thead><tr><?php if ($type === 'products'): ?><th>Sản phẩm</th><th>SKU</th><th>Giá</th><th>Tồn kho</th><th>Trạng thái</th><th>Thao tác</th><?php elseif ($type === 'articles'): ?><th>Bài viết</th><th>Trạng thái</th><th>Ngày đăng</th><th>Thao tác</th><?php elseif ($type === 'faqs'): ?><th>Câu hỏi</th><th>Danh mục</th><th>Trạng thái</th><th>Thao tác</th><?php elseif ($type === 'faq-categories'): ?><th>Danh mục</th><th>Thứ tự</th><th>Số câu hỏi</th><th>Thao tác</th><?php elseif ($type === 'contacts'): ?><th>Người gửi</th><th>Tiêu đề / nội dung</th><th>Trạng thái</th><th>Thời gian</th><th>Thao tác</th><?php elseif ($type === 'carts'): ?><th>Giỏ hàng</th><th>Khách hàng</th><th>Sản phẩm</th><th>Cập nhật</th><th>Trạng thái</th><?php elseif ($type === 'orders'): ?><th>Mã đơn</th><th>Khách hàng</th><th>Liên hệ</th><th>Tổng tiền</th><th>Trạng thái</th><?php else: ?><th>Người dùng / Nội dung</th><th>Đối tượng</th><th>Trạng thái</th><th>Thời gian</th><th>Thao tác</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr>
<?php if ($type === 'products'): ?><td><?= e($row['name']) ?></td><td><?= e($row['sku']) ?></td><td><?= number_format((int) $row['price'], 0, ',', '.') ?>₫</td><td><?= (int) $row['stock'] ?></td><td><?= (int) $row['is_active'] ? 'Đang bán' : 'Đã ẩn' ?></td><td><a class="button button-small" href="<?= e(url('admin/manage.php?type=products&edit=' . (int) $row['id'])) ?>">Sửa</a><form method="post" action="<?= e(url('admin/manage.php?type=products')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="text-button danger-text" type="submit">Xóa</button></form></td>
<?php elseif ($type === 'articles'): ?><td><a href="<?= e(url('article.php?slug=' . rawurlencode($row['slug']))) ?>"><?= e($row['title']) ?></a></td><td><?= $row['status'] === 'published' ? 'Đã đăng' : 'Bản nháp' ?></td><td><?= e(display_date($row['published_at'])) ?></td><td><a class="button button-small" href="<?= e(url('admin/manage.php?type=articles&edit=' . (int) $row['id'])) ?>">Sửa</a><form method="post" action="<?= e(url('admin/manage.php?type=articles')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="text-button danger-text" type="submit">Xóa</button></form></td>
<?php elseif ($type === 'faqs'): ?><td><?= e($row['question']) ?></td><td><?= e($row['category']) ?></td><td><?= $row['status'] === 'published' ? 'Hiển thị' : 'Bản nháp' ?></td><td><a class="button button-small" href="<?= e(url('admin/manage.php?type=faqs&edit=' . (int) $row['id'])) ?>">Sửa</a><form method="post" action="<?= e(url('admin/manage.php?type=faqs')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="text-button danger-text" type="submit">Xóa</button></form></td>
<?php elseif ($type === 'faq-categories'): ?><td><?= e($row['name']) ?></td><td><?= (int) $row['sort_order'] ?></td><td><?= (int) $row['faq_count'] ?></td><td><a class="button button-small" href="<?= e(url('admin/manage.php?type=faq-categories&edit=' . (int) $row['id'])) ?>">Sửa</a><form method="post" action="<?= e(url('admin/manage.php?type=faq-categories')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="text-button danger-text" type="submit">Xóa</button></form></td>
<?php elseif ($type === 'contacts'): ?><td><?= e($row['display_name']) ?><br><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a><br><?= e($row['phone']) ?></td><td><strong><?= e($row['subject']) ?></strong><details><summary>Xem nội dung</summary><?php $contact = one('SELECT message,reply FROM contacts WHERE id=?', [$row['id']]); ?><p class="store-body"><?= e($contact['message']) ?></p><?php if ($contact['reply']): ?><p><strong>Phản hồi:</strong> <?= e($contact['reply']) ?></p><?php endif; ?></details></td><td><form method="post" action="<?= e(url('admin/manage.php?type=contacts')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><select name="status"><option value="unread" <?= $row['status'] === 'unread' ? 'selected' : '' ?>>Chưa đọc</option><option value="read" <?= $row['status'] === 'read' ? 'selected' : '' ?>>Đã đọc</option><option value="replied" <?= $row['status'] === 'replied' ? 'selected' : '' ?>>Đã phản hồi</option></select><textarea name="reply" maxlength="5000" placeholder="Nội dung phản hồi (bắt buộc nếu đã phản hồi)"></textarea><button class="button button-small" type="submit">Cập nhật</button></form></td><td><?= e(display_date($row['created_at'], true)) ?></td><td><form method="post" action="<?= e(url('admin/manage.php?type=contacts')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="text-button danger-text" type="submit">Xóa</button></form></td>
<?php elseif ($type === 'carts'): ?><td>#<?= (int) $row['id'] ?><br><span class="small muted"><?= e(substr($row['cart_token'], 0, 12)) ?>…</span></td><td><?= e($row['customer_name'] ?: 'Khách chưa nhập thông tin') ?><br><?= e($row['customer_email']) ?><br><?= e($row['customer_phone']) ?></td><td><?php $cart_items = run('SELECT p.name,ci.quantity FROM cart_items ci JOIN products p ON p.id=ci.product_id WHERE ci.cart_id=?', [$row['id']])->fetchAll(); foreach ($cart_items as $cart_item): ?><div><?= e($cart_item['name']) ?> × <?= (int) $cart_item['quantity'] ?></div><?php endforeach; ?><?php if (!$cart_items): ?><span class="muted">Giỏ trống</span><?php endif; ?></td><td><?= e(display_date($row['updated_at'], true)) ?></td><td><form method="post" action="<?= e(url('admin/manage.php?type=carts')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><select name="status"><?php foreach (['active' => 'Đang hoạt động', 'contacted' => 'Đã liên hệ', 'converted' => 'Đã tạo đơn', 'abandoned' => 'Đã bỏ giỏ'] as $key => $label): ?><option value="<?= e($key) ?>" <?= $row['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><button class="button button-small" type="submit">Cập nhật</button></form></td>
<?php elseif ($type === 'orders'): ?><td><?= e($row['order_code']) ?><br><span class="small muted"><?= e(display_date($row['created_at'], true)) ?></span></td><td><?= e($row['customer_name']) ?></td><td><?= e($row['email']) ?><br><?= e($row['phone']) ?></td><td><?= number_format((int) $row['total'], 0, ',', '.') ?>₫</td><td><form method="post" action="<?= e(url('admin/manage.php?type=orders')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><select name="status"><?php foreach (['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy'] as $key => $label): ?><option value="<?= e($key) ?>" <?= $row['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><button class="button button-small" type="submit">Lưu trạng thái</button><details><summary>Chi tiết nhận hàng</summary><p><?= e($row['email']) ?> · <?= e($row['phone']) ?></p><?php $order_items = run('SELECT product_name,sku,quantity,unit_price FROM order_items WHERE order_id=?', [$row['id']])->fetchAll(); foreach ($order_items as $line): ?><p><?= e($line['product_name']) ?> (<?= e($line['sku']) ?>) × <?= (int) $line['quantity'] ?> · <?= number_format((int) $line['unit_price'],0,',','.') ?>₫</p><?php endforeach; ?></details></form></td>
<?php else: ?><td><strong><?= e($row['display_name']) ?></strong><p class="store-body"><?= e(mb_substr($row['content'], 0, 180)) ?></p></td><td><?= $row['target_type'] === 'article' ? 'Bài viết #' : 'Sản phẩm #' ?><?= (int) $row['target_id'] ?></td><td><?= e(['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'hidden' => 'Đã ẩn'][$row['status']]) ?></td><td><?= e(display_date($row['created_at'], true)) ?></td><td><form method="post" action="<?= e(url('admin/manage.php?type=comments')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><select name="status"><option value="pending" <?= $row['status'] === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option><option value="approved" <?= $row['status'] === 'approved' ? 'selected' : '' ?>>Duyệt</option><option value="hidden" <?= $row['status'] === 'hidden' ? 'selected' : '' ?>>Ẩn</option></select><button class="button button-small" type="submit">Lưu</button></form><form method="post" action="<?= e(url('admin/manage.php?type=comments')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="text-button danger-text" type="submit">Xóa</button></form></td><?php endif; ?>
</tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="6">Không có dữ liệu phù hợp.</td></tr><?php endif; ?></tbody></table></div><div class="table-footer"><span><?= (int) $total ?> kết quả</span><?= pagination_links('admin/manage.php', $page, $pages, ['type' => $type, 'q' => $keyword]) ?></div></section><?php endif; ?>
<dialog class="confirm-dialog" id="confirm-dialog" aria-labelledby="confirm-title"><h2 id="confirm-title">Xác nhận thao tác</h2><p id="confirm-message"></p><div class="form-actions"><button class="button" type="button" id="cancel-confirm">Quay lại</button><button class="button button-primary" type="button" id="accept-confirm">Xác nhận</button></div></dialog>
<?php page_footer(true); ?>
