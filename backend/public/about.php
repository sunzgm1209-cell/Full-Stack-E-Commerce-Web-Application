<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$user = current_user();
page_header('Giới thiệu', $user, 'store');
?>
<section class="page-heading"><p class="eyebrow accent">GEARBYTE / VỀ CHÚNG TÔI</p><h1>Thiết lập không gian của riêng bạn</h1><p><?= e(setting('about_intro', 'Gearbyte mang đến phụ kiện công nghệ và gaming giúp bạn hoàn thiện góc setup theo cách riêng.')) ?></p></section>
<div class="store-grid"><section class="store-panel"><img src="<?= e(store_image_url(setting('about_image', 'about-banner') ?: 'about-banner')) ?>" width="900" height="500" alt="Không gian Gearbyte"><h2><?= e(setting('company_name', 'Gearbyte')) ?></h2><p class="store-body"><?= e(setting('about_intro')) ?></p><p>Chúng tôi tập trung vào bàn phím, chuột, âm thanh và phụ kiện thiết lập không gian làm việc, giải trí.</p><a class="button button-primary" href="<?= e(url('products.php')) ?>">Xem sản phẩm</a></section><section class="store-panel"><h2>Liên hệ</h2><p><?= e(setting('contact_address')) ?></p><p><?= e(setting('contact_phone')) ?></p><p><?= e(setting('contact_email')) ?></p><a class="button" href="<?= e(url('contact.php')) ?>">Gửi lời nhắn</a></section></div>
<?php page_footer(); ?>
