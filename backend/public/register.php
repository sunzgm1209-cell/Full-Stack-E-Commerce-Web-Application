<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
if (current_user()) {
    redirect('index.php');
}
$errors = [];
$name = '';
$email = '';
$phone = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = text_input('display_name');
    $email = mb_strtolower(text_input('email'));
    $phone = text_input('phone');
    $password = password_input('password');
    if (!hash_equals($password, password_input('confirm_password'))) {
        $errors[] = 'Xác nhận mật khẩu chưa khớp.';
    } else {
        try {
            register_account($name, $email, $phone, $password);
            flash('success', 'Tạo tài khoản thành công. Chào mừng bạn đến với Gearbyte!');
            redirect('profile.php');
        } catch (DomainException $error) {
            $errors[] = $error->getMessage();
        }
    }
}
page_header('Tạo tài khoản', null, 'login');
?>
<section class="login-layout" aria-labelledby="register-title"><div class="login-story"><p class="eyebrow accent">JOIN THE GEARBYTE COMMUNITY</p><h1>Không gian của bạn.<br>Trải nghiệm <span class="accent">của riêng bạn.</span></h1><p>Tạo tài khoản để quản lý hồ sơ, lưu thông tin đơn hàng và tham gia cộng đồng Gearbyte.</p><div class="login-feature"><?= icon('user') ?><div><strong>Hồ sơ cá nhân</strong><span>Chủ động cập nhật thông tin liên hệ.</span></div></div><div class="login-feature"><?= icon('shield') ?><div><strong>Bảo mật tài khoản</strong><span>Mật khẩu được băm và phiên được bảo vệ.</span></div></div><div class="login-monogram" aria-hidden="true">G<span>.</span></div></div>
<div class="panel login-card"><p class="eyebrow muted">BẮT ĐẦU CÙNG GEARBYTE</p><h2 id="register-title">Tạo tài khoản</h2><p class="muted">Các trường có dấu * là bắt buộc.</p><?php errors_block($errors); ?><form method="post" action="<?= e(url('register.php')) ?>" class="form-stack"><?= csrf_field() ?><label class="field">Họ và tên <span class="required">*</span><input name="display_name" required minlength="2" maxlength="80" autocomplete="name" value="<?= e($name) ?>"></label><label class="field">Email <span class="required">*</span><input name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($email) ?>"></label><label class="field">Số điện thoại<input name="phone" type="tel" maxlength="20" pattern="(?:0[35789][0-9]{8}|\+84[35789][0-9]{8})" value="<?= e($phone) ?>" placeholder="0901234567"></label><label class="field">Mật khẩu <span class="required">*</span><input name="password" type="password" required minlength="10" maxlength="64" autocomplete="new-password" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{10,64}" aria-describedby="password-hint"></label><small id="password-hint">10–64 ký tự, có chữ hoa, chữ thường và số.</small><label class="field">Xác nhận mật khẩu <span class="required">*</span><input name="confirm_password" type="password" required minlength="10" maxlength="64" autocomplete="new-password"></label><button type="submit" class="button button-primary full-width">Đăng ký <?= icon('arrow') ?></button></form><p class="login-help">Đã có tài khoản? <a href="<?= e(url('login.php')) ?>">Đăng nhập</a></p></div></section>
<?php page_footer(); ?>
