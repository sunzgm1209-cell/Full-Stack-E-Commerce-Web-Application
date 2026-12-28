<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$user = current_user();
$errors = [];
$values = ['display_name' => $user['display_name'] ?? '', 'email' => $user['email'] ?? '', 'phone' => $user['phone'] ?? '', 'subject' => '', 'message' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($values as $key => $_) {
        $values[$key] = text_input($key);
    }
    if (mb_strlen($values['display_name']) < 2 || mb_strlen($values['display_name']) > 100) {
        $errors[] = 'Họ tên phải có từ 2 đến 100 ký tự.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 190) {
        $errors[] = 'Email không hợp lệ.';
    }
    if ($values['phone'] !== '' && !preg_match('/\A(?:0[35789][0-9]{8}|\+84[35789][0-9]{8})\z/', $values['phone'])) {
        $errors[] = 'Số điện thoại không hợp lệ.';
    }
    if (mb_strlen($values['subject']) < 3 || mb_strlen($values['subject']) > 180 || mb_strlen($values['message']) < 10 || mb_strlen($values['message']) > 5000) {
        $errors[] = 'Tiêu đề cần 3–180 ký tự, nội dung liên hệ cần 10–5.000 ký tự.';
    }
    if (!$errors) {
        run('INSERT INTO contacts (display_name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)', [$values['display_name'], mb_strtolower($values['email']), $values['phone'], $values['subject'], $values['message']]);
        flash('success', 'Đã gửi liên hệ. Cảm ơn bạn đã nhắn tin cho Gearbyte.');
        redirect('contact.php');
    }
}
page_header('Liên hệ', $user, 'store');
?>
<section class="page-heading"><p class="eyebrow accent">GEARBYTE / LIÊN HỆ</p><h1>Chúng tôi sẵn sàng hỗ trợ</h1><p><?= e(setting('about_intro')) ?></p></section>
<div class="store-grid store-grid-contact"><section class="store-panel"><h2>Thông tin cửa hàng</h2><p><strong>Điện thoại:</strong> <?= e(setting('contact_phone', '028 7300 2026')) ?></p><p><strong>Email:</strong> <?= e(setting('contact_email', 'hello@gearbyte.test')) ?></p><p><strong>Địa chỉ:</strong> <?= e(setting('contact_address', '268 Lý Thường Kiệt, Quận 10, TP. Hồ Chí Minh')) ?></p></section><section class="store-panel"><h2>Gửi liên hệ</h2><?php errors_block($errors); ?><form class="store-form" method="post" action="<?= e(url('contact.php')) ?>"><?= csrf_field() ?><label>Họ và tên<input name="display_name" required minlength="2" maxlength="100" value="<?= e($values['display_name']) ?>"></label><label>Email<input name="email" type="email" required maxlength="190" value="<?= e($values['email']) ?>"></label><label>Số điện thoại<input name="phone" type="tel" maxlength="20" value="<?= e($values['phone']) ?>"></label><label>Tiêu đề<input name="subject" required minlength="3" maxlength="180" value="<?= e($values['subject']) ?>"></label><label>Nội dung<textarea name="message" required minlength="10" maxlength="5000"><?= e($values['message']) ?></textarea></label><button class="button button-primary" type="submit">Gửi liên hệ</button></form></section></div>
<?php page_footer(); ?>
