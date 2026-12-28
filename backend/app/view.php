<?php
declare(strict_types=1);

function icon(string $name): string
{
    $paths = [
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
        'users' => '<path d="M16 21v-2a6 6 0 0 0-12 0v2m16 0v-2a5 5 0 0 0-3-4"/><circle cx="10" cy="7" r="4"/><path d="M17 3a4 4 0 0 1 0 8"/>',
        'shield' => '<path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6l8-3Z"/><path d="m8 12 3 3 5-6"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="4"/><circle cx="8" cy="8" r="1.5"/><path d="m3 17 5-5 4 4 4-6 5 7"/>',
        'arrow' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'logout' => '<path d="M9 4H4v16h5m5-4 4-4-4-4m-5 4h13"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
        'lock' => '<rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/>',
        'unlock' => '<rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 7-3m-3 11v2"/>',
        'key' => '<circle cx="8" cy="9" r="5"/><path d="m12 13 8 8m-4-4 3-3m-6 0 3-3"/>',
        'check' => '<path d="m5 12 4 4L20 5"/>',
        'upload' => '<path d="M12 16V3m-5 5 5-5 5 5M4 16v5h16v-5"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3 6 9 7 9-7"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4m8-4v4"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">' . ($paths[$name] ?? $paths['user']) . '</svg>';
}

function brand(): string
{
    return '<a class="brand" href="' . e(url('../../trang-chu.html')) . '" aria-label="Gearbyte — Trang chủ"><span class="brand-mark" aria-hidden="true">G</span>GEARBYTE<span class="brand-dot">.</span></a>';
}

function avatar_img(array $user, string $class = 'avatar'): string
{
    return '<img class="' . e($class) . '" src="' . e(avatar_url($user)) . '" width="96" height="96" alt="Ảnh đại diện của ' . e($user['display_name']) . '">';
}

function status_badge(array $user): string
{
    return '<span class="badge ' . ($user['status'] === 'active' ? 'badge-success' : 'badge-muted') . '"><span class="status-dot" aria-hidden="true"></span>' . ($user['status'] === 'active' ? 'Đang hoạt động' : 'Đã khóa') . '</span>';
}

function page_header(string $title, ?array $user = null, string $area = 'profile', string $active = 'info'): void
{
    $admin = $area === 'admin';
    $store = $area === 'store';
    $admin_file = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $admin_type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
    $document_title = preg_match('/\s\|\s*Gearbyte\z/i', $title) ? $title : $title . ' | Gearbyte';
    $menu = [
        ['admin/index.php', 'Tổng quan', $admin_file === 'index.php'],
        ['admin/manage.php?type=products', 'Sản phẩm', $admin_type === 'products'],
        ['admin/manage.php?type=articles', 'Tin tức', $admin_type === 'articles'],
        ['admin/manage.php?type=faqs', 'Hỏi / đáp', $admin_type === 'faqs' || $admin_type === 'faq-categories'],
        ['admin/manage.php?type=contacts', 'Liên hệ', $admin_type === 'contacts'],
        ['admin/manage.php?type=carts', 'Giỏ hàng', $admin_type === 'carts'],
        ['admin/manage.php?type=orders', 'Đơn hàng', $admin_type === 'orders'],
        ['admin/manage.php?type=comments', 'Bình luận', $admin_type === 'comments'],
        ['admin/users.php', 'Người dùng', $admin_file === 'users.php' || $admin_file === 'user.php'],
        ['admin/manage.php?type=settings', 'Thông tin website', $admin_type === 'settings'],
    ];
    ?><!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="<?= $store ? 'index, follow' : 'noindex, nofollow' ?>">
    <meta name="description" content="<?= e($store ? setting('about_intro', 'Gearbyte - phụ kiện công nghệ và gaming cho góc setup của bạn.') : 'Quản lý hồ sơ, bảo mật và tài khoản thành viên Gearbyte.') ?>">
    <title><?= e($document_title) ?></title>
    <link rel="icon" href="<?= e(url('assets/images/favicon.svg')) ?>" type="image/svg+xml">
    <?php if ($admin): ?><link rel="stylesheet" href="<?= e(url('assets/vendor/tailadmin/tailadmin.css')) ?>"><?php endif; ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/background.css')) ?>">
    <script defer src="<?= e(url('assets/js/app.js')) ?>"></script>
</head>
<body class="<?= $admin ? 'admin-page' : ($store ? 'store-page' : ($area === 'login' ? 'login-page' : 'profile-page')) ?>">
<a class="skip-link" href="#main">Đến nội dung chính</a>
<?php if ($admin): ?>
<aside class="admin-sidebar" id="admin-sidebar" aria-label="Điều hướng quản trị">
    <div class="sidebar-brand"><?= brand() ?></div>
    <p class="menu-caption">KHÔNG GIAN QUẢN TRỊ</p>
    <nav><?php foreach ($menu as $item): ?><a class="menu-item <?= $item[2] ? 'menu-item-active active' : 'menu-item-inactive' ?>" href="<?= e(url($item[0])) ?>" <?= $item[2] ? 'aria-current="page"' : '' ?>><?= e($item[1]) ?></a><?php endforeach; ?><a class="menu-item menu-item-inactive" href="<?= e(url('profile.php')) ?>"><?= icon('user') ?> Hồ sơ của tôi</a></nav>
    <div class="sidebar-note"><?= icon('shield') ?><strong>Quản lý có trách nhiệm.</strong><p>Giữ thông tin thành viên an toàn và kiểm soát quyền truy cập.</p><small>TailAdmin · Free edition</small></div>
</aside>
<div class="admin-workspace">
<?php endif; ?>
<header class="site-header"><div class="<?= $admin ? 'admin-topbar' : 'container topbar' ?>">
    <?php if ($admin): ?><div class="flex"><button class="icon-button mobile-menu" id="menu-toggle" type="button" aria-expanded="false" aria-controls="admin-sidebar" aria-label="Mở menu quản trị"><?= icon('menu') ?></button><span class="header-caption">Quản trị Gearbyte</span></div><?php else: ?><?= brand() ?><nav class="backend-nav" aria-label="Điều hướng"><a href="<?= e(url('products.php')) ?>">Sản phẩm</a><a href="<?= e(url('about.php')) ?>">Giới thiệu</a><a href="<?= e(url('news.php')) ?>">Tin tức</a><a href="<?= e(url('faq.php')) ?>">Hỏi đáp</a><a href="<?= e(url('contact.php')) ?>">Liên hệ</a><a href="<?= e(url('cart.php')) ?>">Giỏ hàng</a></nav><?php endif; ?>
    <?php if ($user): ?><div class="header-account"><?= avatar_img($user, 'avatar avatar-small') ?><div class="header-person"><strong><?= e($user['display_name']) ?></strong><span><?= $user['role'] === 'admin' ? 'Quản trị viên' : 'Thành viên Gearbyte' ?></span></div><a class="button button-small" href="<?= e(url('profile.php')) ?>">Tài khoản</a><form action="<?= e(url('logout.php')) ?>" method="post"><?= csrf_field() ?><button class="icon-button" type="submit" aria-label="Đăng xuất" title="Đăng xuất"><?= icon('logout') ?></button></form></div><?php else: ?><a class="header-caption" href="<?= e(url('login.php')) ?>">Đăng nhập / Đăng ký</a><?php endif; ?>
</div></header>
<main id="main" class="<?= $admin ? 'admin-main' : 'container page-main' ?>">
<?php foreach (flashes() as $message): ?><div class="notice notice-<?= e($message['type']) ?>" role="status"><?= icon($message['type'] === 'success' ? 'check' : 'shield') ?><span><?= e($message['message']) ?></span></div><?php endforeach; ?>
<?php
}

function page_footer(bool $admin = false): void
{
    ?></main><footer class="<?= $admin ? 'admin-footer' : 'container site-footer' ?>"><span>© <?= date('Y') ?> Gearbyte.</span><span>Thiết lập tài khoản. Làm chủ trải nghiệm.</span></footer><?php if ($admin): ?></div><?php endif; ?></body></html><?php
}

function profile_navigation(array $user, string $tab): void
{
    ?>
    <aside class="account-sidebar">
        <div class="identity-card">
            <?= avatar_img($user, 'avatar avatar-large') ?>
            <h2><?= e($user['display_name']) ?></h2>
            <p><?= e($user['email']) ?></p>
            <span class="badge badge-brand"><?= $user['role'] === 'admin' ? 'Quản trị viên' : 'Thành viên Gearbyte' ?></span>
        </div>
        <nav class="account-nav" aria-label="Thiết lập tài khoản">
            <?php foreach (['info' => ['user', 'Thông tin cá nhân'], 'security' => ['shield', 'Mật khẩu & bảo mật'], 'avatar' => ['image', 'Ảnh đại diện']] as $key => $item): ?>
                <a href="<?= e(url('profile.php?tab=' . $key)) ?>" class="<?= $tab === $key ? 'active' : '' ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= icon($item[0]) ?> <?= e($item[1]) ?></a>
            <?php endforeach; ?>
            <a href="<?= e(url('orders.php')) ?>">Đơn hàng của tôi</a>
            <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= e(url('admin/index.php')) ?>"><?= icon('users') ?> Không gian quản trị <?= icon('arrow') ?></a>
            <?php endif; ?>
            <a href="<?= e(url('../../trang-chu.html')) ?>">Về cửa hàng</a>
        </nav>
        <div class="account-since"><span class="eyebrow">THÀNH VIÊN TỪ</span><strong><?= e(display_date($user['created_at'])) ?></strong></div>
    </aside>
    <?php
}

function errors_block(array $errors): void
{
    if (!$errors) {
        return;
    }
    ?><div class="notice notice-error" role="alert"><div><strong>Vui lòng kiểm tra lại</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div><?php
}
