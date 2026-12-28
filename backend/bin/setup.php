<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
try {
    foreach (['pdo_mysql', 'mbstring', 'fileinfo', 'gd'] as $extension) {
        if (!extension_loaded($extension)) {
            throw new RuntimeException('Cần bật PHP extension: ' . $extension);
        }
    }
    if (!preg_match('/\A[A-Za-z0-9_]{1,64}\z/', $config['db_name'])) {
        throw new RuntimeException('Tên database chỉ được chứa chữ, số và dấu gạch dưới.');
    }
    $connection = new PDO('mysql:host=' . $config['db_host'] . ';port=' . $config['db_port'] . ';charset=utf8mb4', $config['db_user'], $config['db_password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $connection->exec('CREATE DATABASE IF NOT EXISTS `' . $config['db_name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    db()->exec(file_get_contents(APP_ROOT . '/database/schema.sql'));
    foreach (['avatars', 'sessions', 'uploads'] as $directory) {
        $path = $config['storage_path'] . '/' . $directory;
        if (!is_dir($path) && !mkdir($path, 0750, true) && !is_dir($path)) {
            throw new RuntimeException('Không tạo được thư mục: ' . $directory);
        }
    }
    if (in_array('--demo', $argv, true)) {
        if ((int) one('SELECT COUNT(*) AS total FROM users')['total'] !== 0) {
            throw new RuntimeException('Chỉ seed demo trên database chưa có người dùng. Không ghi đè dữ liệu đang tồn tại.');
        }
        transaction(function (): void {
            $names = ['Nguyễn Minh An', 'Trần Gia Huy', 'Lê Hoàng Nam', 'Phạm Ngọc Linh', 'Võ Tuấn Anh', 'Đặng Thanh Hà', 'Bùi Quang Minh', 'Ngô Hải Yến', 'Đỗ Đức Anh', 'Hoàng Thảo Vy', 'Lý Minh Khang', 'Phan Bảo Ngọc'];
            $admin_hash = hash_password('Admin@12345');
            $member_hash = hash_password('Member@12345');
            run("INSERT INTO users (display_name, email, password_hash, role) VALUES (?, ?, ?, 'admin')", ['Quản trị Gearbyte', 'admin@gearbyte.test', $admin_hash]);
            foreach ($names as $index => $name) {
                run('INSERT INTO users (display_name, email, password_hash, phone, status) VALUES (?, ?, ?, ?, ?)', [$name, $index === 0 ? 'an@gearbyte.test' : 'member' . ($index + 1) . '@gearbyte.test', $member_hash, '090000' . str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT), $index === 4 ? 'locked' : 'active']);
            }
        });
        $admin_id = (int) one("SELECT id FROM users WHERE email = 'admin@gearbyte.test'")['id'];
        $products = [
            ['Bàn phím cơ NOVA K75', 'nova-k75', 'NVA-K75', 'NOVA', 'keyboard', 1490000, 1790000, 24, '75% layout · Hot-swap · 3 chế độ', 'Trắng / Cam', 'USB-C / Bluetooth / 2.4GHz', 'Nổi bật', 'keyboard.svg'],
            ['Chuột gaming PULSE X1', 'pulse-x1', 'PLS-X1', 'PULSE', 'mouse', 890000, 1090000, 35, '56g siêu nhẹ · 26.000 DPI', 'Đen / Cam', 'USB-C / 2.4GHz', 'Bán chạy', 'mouse.svg'],
            ['Tai nghe gaming VORTEX H7', 'vortex-h7', 'VTX-H7', 'VORTEX', 'audio', 1290000, 1490000, 18, 'Âm thanh vòm · Micro chống ồn', 'Đen', 'USB-C / 3.5mm', 'Mới', 'headset.svg'],
            ['Hub USB-C CORE 7-in-1', 'core-hub7', 'COR-HUB7', 'CORE', 'accessory', 650000, 790000, 42, '7 cổng kết nối · HDMI · USB-C PD', 'Xám', 'USB-C', '', 'hub.svg'],
            ['Bàn phím cơ NOVA T68', 'nova-t68', 'NVA-T68', 'NOVA', 'keyboard', 1190000, 1390000, 16, '65% layout · Gasket mount', 'Xám đen', 'USB-C / Bluetooth', '', 'keyboard-dark.svg'],
            ['Tay cầm PULSE Pad Pro', 'pulse-padpro', 'PLS-PADPRO', 'PULSE', 'controller', 990000, 1190000, 21, 'Hall Effect · Rung kép · Đa nền tảng', 'Trắng / Cam', 'USB-C / Bluetooth', 'Nổi bật', 'controller.svg'],
        ];
        foreach ($products as $product) {
            run('INSERT INTO products (name, slug, sku, brand, category, price, old_price, stock, features, color, connection, badge, description, image_path, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', array_merge(array_slice($product, 0, 12), [$product[0] . ' là phụ kiện được thiết kế để hoàn thiện góc setup. ' . $product[8] . '.'], [substr($product[12], 0, -4), 1]));
        }
        run('INSERT INTO faq_categories (name, sort_order) VALUES (?, ?), (?, ?), (?, ?)', ['Đặt hàng', 1, 'Giao hàng', 2, 'Bảo hành', 3]);
        $categories = run('SELECT id, name FROM faq_categories')->fetchAll();
        $category_ids = [];
        foreach ($categories as $category) {
            $category_ids[$category['name']] = (int) $category['id'];
        }
        run('INSERT INTO faqs (category_id, question, answer, status, sort_order) VALUES (?, ?, ?, ?, ?), (?, ?, ?, ?, ?), (?, ?, ?, ?, ?)', [
            $category_ids['Đặt hàng'], 'Làm sao để đặt hàng?', 'Thêm sản phẩm vào giỏ, điền thông tin nhận hàng và xác nhận đặt hàng. Đơn hàng sẽ được lưu để quản trị viên xử lý.', 'published', 1,
            $category_ids['Giao hàng'], 'Phí giao hàng được tính thế nào?', 'Phí giao hàng mẫu là 30.000đ, miễn phí cho đơn hàng từ 1.500.000đ.', 'published', 1,
            $category_ids['Bảo hành'], 'Sản phẩm được bảo hành bao lâu?', 'Thời hạn bảo hành tùy theo sản phẩm; vui lòng kiểm tra thông tin chi tiết trên trang sản phẩm.', 'published', 1,
        ]);
        run('INSERT INTO articles (title, slug, excerpt, body, keywords, meta_title, meta_description, image_path, status, author_id, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())', [
            'Bắt đầu xây dựng góc setup của riêng bạn', 'bat-dau-xay-dung-goc-setup', 'Những gợi ý cơ bản để lựa chọn phụ kiện phù hợp với không gian và nhu cầu.', "Một góc setup tốt bắt đầu từ nhu cầu thực tế. Hãy ưu tiên thiết bị phù hợp với công việc, không gian sử dụng và ngân sách của bạn.\n\nBàn phím, chuột và tai nghe nên được lựa chọn đồng bộ về công năng trước khi cân nhắc màu sắc. Dữ liệu trong website là nội dung minh họa cho bài tập lớn.", 'setup, phụ kiện, gearbyte', 'Bắt đầu xây dựng góc setup | Gearbyte', 'Gợi ý lựa chọn phụ kiện công nghệ và gaming theo nhu cầu.', 'news-1', 'published', $admin_id,
        ]);
        run('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?), (?, ?), (?, ?), (?, ?), (?, ?), (?, ?)', [
            'company_name', 'Gearbyte', 'contact_email', 'hello@gearbyte.test', 'contact_phone', '028 7300 2026', 'contact_address', '268 Lý Thường Kiệt, Quận 10, TP. Hồ Chí Minh', 'about_intro', 'Gearbyte mang đến phụ kiện công nghệ và gaming giúp bạn hoàn thiện góc setup theo cách riêng.', 'about_image', '',
        ]);
        echo "Demo users and store data created. Credentials are documented in README.md.\n";
    }
    echo "Database and storage ready: " . $config['db_name'] . "\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Setup failed: ' . $error->getMessage() . "\n");
    exit(1);
}
