<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
if (current_user()) {
    redirect('index.php');
}
$errors = [];
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = mb_strtolower(text_input('email'));
    $password = password_input('password');
    if (mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || strlen($password) > 256) {
        $errors[] = 'Vui lòng nhập email hợp lệ và mật khẩu của bạn.';
    } elseif (!login_user($email, $password)) {
        $errors[] = 'Email, mật khẩu chưa đúng hoặc tài khoản đang bị hạn chế. Sau 5 lần sai, vui lòng chờ 15 phút trước khi thử lại.';
    } else {
        redirect('index.php');
    }
}
page_header('Đăng nhập', null, 'login');
?>
<section class="login-layout" aria-labelledby="login-title"><div class="login-story"><p class="eyebrow accent">YOUR ACCOUNT. YOUR SPACE.</p><h1>Một tài khoản.<br>Trải nghiệm <span class="accent">của riêng bạn.</span></h1><p>Cập nhật hồ sơ, giữ tài khoản an toàn và tiếp tục hành trình cùng Gearbyte.</p><div class="login-feature"><?= icon('user') ?><div><strong>Thông tin luôn là của bạn</strong><span>Chủ động cập nhật hồ sơ cá nhân.</span></div></div><div class="login-feature"><?= icon('shield') ?><div><strong>An tâm trong từng thiết lập</strong><span>Kiểm soát mật khẩu và phiên đăng nhập.</span></div></div><div class="login-monogram" aria-hidden="true">G<span>.</span></div></div>
<div class="panel login-card"><p class="eyebrow muted">CHÀO MỪNG TRỞ LẠI</p><h2 id="login-title">Đăng nhập</h2><p class="muted">Vào không gian tài khoản của bạn.</p><?php errors_block($errors); ?><form method="post" action="<?= e(url('login.php')) ?>" class="form-stack"><?= csrf_field() ?><label class="field" for="login-email">Email<input id="login-email" name="email" type="email" autocomplete="username" required maxlength="190" value="<?= e($email) ?>" placeholder="ban@example.com"></label><div class="field"><label for="login-password">Mật khẩu</label><span class="password-wrap"><input id="login-password" name="password" type="password" autocomplete="current-password" required maxlength="256" placeholder="Nhập mật khẩu"><button class="password-toggle" type="button" data-password-toggle="login-password" aria-label="Hiện mật khẩu" aria-pressed="false"><?= icon('eye') ?></button></span></div><button type="submit" class="button button-primary full-width">Đăng nhập <?= icon('arrow') ?></button></form><p class="login-help"><?= icon('lock') ?> Thông tin đăng nhập được bảo vệ bằng phiên riêng.</p><p class="login-help">Chưa có tài khoản? <a href="<?= e(url('register.php')) ?>">Đăng ký thành viên</a></p></div></section>
<?php page_footer(); ?>
