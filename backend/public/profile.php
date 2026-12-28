<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$user = require_user(true);
$tab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'info';
if (!in_array($tab, ['info', 'security', 'avatar'], true)) {
    $tab = 'info';
}
if ((int) $user['must_change_password']) {
    $tab = 'security';
}
$values = $user;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = text_input('action');
    if ((int) $user['must_change_password'] && $action !== 'password') {
        $errors[] = 'Bạn cần đổi mật khẩu tạm trước khi thực hiện thao tác khác.';
    } else {
        try {
            if ($action === 'profile') {
                $tab = 'info';
                $values = array_replace($values, array_combine(['display_name', 'email', 'phone', 'address', 'birthday', 'bio'], array_map('text_input', ['display_name', 'email', 'phone', 'address', 'birthday', 'bio'])));
                $errors = profile_errors($values);
                if (!$errors) {
                    update_profile((int) $user['id'], $values, password_input('current_password'));
                    flash('success', 'Đã lưu thông tin cá nhân của bạn.');
                    redirect('profile.php');
                }
            } elseif ($action === 'password') {
                $tab = 'security';
                change_password((int) $user['id'], password_input('current_password'), password_input('new_password'), password_input('confirm_password'));
                flash('success', 'Đã đổi mật khẩu. Các phiên đăng nhập khác đã được kết thúc.');
                redirect('profile.php?tab=security');
            } elseif ($action === 'avatar_upload' || $action === 'avatar_remove') {
                $tab = 'avatar';
                save_avatar((int) $user['id'], $action === 'avatar_upload' ? ($_FILES['avatar'] ?? []) : null);
                flash('success', $action === 'avatar_upload' ? 'Đã cập nhật ảnh đại diện.' : 'Đã đưa ảnh đại diện về mặc định.');
                redirect('profile.php?tab=avatar');
            } else {
                $errors[] = 'Thao tác không hợp lệ.';
            }
        } catch (DomainException $error) {
            $errors[] = $error->getMessage();
        }
    }
}
page_header('Hồ sơ cá nhân', $user, 'profile', $tab);
?>
<div class="page-heading"><p class="eyebrow accent">KHÔNG GIAN CỦA BẠN</p><h1>Thiết lập theo cách của bạn<span class="accent">.</span></h1><p>Thông tin cá nhân, bảo mật và những điều tạo nên bạn.</p></div>
<div class="profile-layout"><?php profile_navigation($user, $tab); ?><section class="profile-content" aria-labelledby="section-title">
<?php errors_block($errors); ?>
<?php if ((int) $user['must_change_password']): ?><div class="notice notice-warning" role="alert"><?= icon('key') ?><span>Quản trị viên đã reset mật khẩu. Hãy dùng mật khẩu tạm ở ô “Mật khẩu hiện tại” và đặt mật khẩu mới trước khi tiếp tục.</span></div><?php endif; ?>
<?php if ($tab === 'info'): ?>
<div class="panel"><div class="section-heading"><div><h2 id="section-title">Thông tin cá nhân</h2><p>Hồ sơ được dùng để nhận diện và liên hệ với bạn.</p></div><span class="section-number">01 /</span></div><form action="<?= e(url('profile.php')) ?>" method="post" id="profile-form" data-original-email="<?= e($user['email']) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="profile"><div class="form-grid"><label class="field full">Họ và tên <span class="required">*</span><input name="display_name" required minlength="2" maxlength="80" autocomplete="name" value="<?= e($values['display_name']) ?>" placeholder="Nhập họ tên của bạn"></label><label class="field">Email <span class="required">*</span><input name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($values['email']) ?>"></label><label class="field">Số điện thoại<input name="phone" type="tel" maxlength="20" autocomplete="tel" pattern="(?:0[35789][0-9]{8}|\+84[35789][0-9]{8})" title="Ví dụ 0901234567 hoặc +84901234567" value="<?= e($values['phone']) ?>" placeholder="0901234567"></label><label class="field">Ngày sinh<input name="birthday" type="date" min="1900-01-01" max="<?= date('Y-m-d') ?>" autocomplete="bday" value="<?= e($values['birthday']) ?>"></label><div class="field field-readonly"><span>Vai trò tài khoản</span><span class="readonly-value"><?= icon('user') ?> <?= $user['role'] === 'admin' ? 'Quản trị viên' : 'Thành viên' ?></span></div><label class="field full">Địa chỉ<textarea name="address" autocomplete="street-address" rows="2" maxlength="255" placeholder="Số nhà, đường, phường/xã, tỉnh/thành phố"><?= e($values['address']) ?></textarea></label><label class="field full">Giới thiệu ngắn<textarea name="bio" rows="3" maxlength="500" placeholder="Một chút về bạn và góc setup yêu thích..."><?= e($values['bio']) ?></textarea><small>Tối đa 500 ký tự.</small></label><label class="field full">Mật khẩu hiện tại <span class="muted">(khi đổi email)</span><input name="current_password" type="password" autocomplete="current-password" maxlength="256" placeholder="Chỉ cần nhập nếu bạn thay đổi email"><small>Đổi email cần xác thực lại để bảo vệ tài khoản.</small></label></div><div class="form-actions"><a class="button" href="<?= e(url('profile.php')) ?>">Bỏ thay đổi</a><button class="button button-primary" type="submit"><?= icon('check') ?> Lưu thông tin</button></div></form></div>
<div class="tip-card"><?= icon('shield') ?><div><strong>Thông tin chính xác, trải nghiệm trọn vẹn.</strong><p>Giữ email và số điện thoại cập nhật để nhận hỗ trợ khi cần.</p></div></div>
<?php elseif ($tab === 'security'): ?>
<div class="panel"><div class="section-heading"><div><h2 id="section-title">Mật khẩu &amp; bảo mật</h2><p>Một mật khẩu riêng giúp tài khoản an toàn hơn.</p></div><span class="section-number">02 /</span></div><form action="<?= e(url('profile.php?tab=security')) ?>" method="post" id="password-form" class="form-stack narrow-form"><?= csrf_field() ?><input type="hidden" name="action" value="password"><div class="field"><label for="current-password">Mật khẩu hiện tại <span class="required">*</span></label><span class="password-wrap"><input id="current-password" name="current_password" type="password" required autocomplete="current-password" maxlength="256"><button class="password-toggle" type="button" data-password-toggle="current-password" aria-label="Hiện mật khẩu hiện tại" aria-pressed="false"><?= icon('eye') ?></button></span></div><div class="field"><label for="new-password">Mật khẩu mới <span class="required">*</span></label><span class="password-wrap"><input id="new-password" name="new_password" type="password" required minlength="10" maxlength="64" autocomplete="new-password" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{10,64}" aria-describedby="password-hint"><button class="password-toggle" type="button" data-password-toggle="new-password" aria-label="Hiện mật khẩu mới" aria-pressed="false"><?= icon('eye') ?></button></span><small id="password-hint">10–64 ký tự, có chữ hoa, chữ thường và số. Tối đa 72 byte.</small></div><label class="field">Nhập lại mật khẩu mới <span class="required">*</span><input id="confirm-password" name="confirm_password" type="password" required minlength="10" maxlength="64" autocomplete="new-password"></label><div class="password-rules" aria-live="polite" id="password-rules"><span data-rule="length">10–64 ký tự</span><span data-rule="upper">Chữ hoa</span><span data-rule="lower">Chữ thường</span><span data-rule="number">Chữ số</span></div><div class="form-actions"><button class="button button-primary" type="submit"><?= icon('key') ?> Đổi mật khẩu</button></div></form></div><div class="tip-card"><?= icon('lock') ?><div><strong>Bạn vẫn đăng nhập trên trình duyệt này.</strong><p>Đổi mật khẩu sẽ kết thúc các phiên đăng nhập khác của tài khoản.</p><p>Lần đổi gần nhất: <?= e(display_date($user['password_changed_at'], true)) ?>.</p></div></div>
<?php else: ?>
<div class="panel"><div class="section-heading"><div><h2 id="section-title">Ảnh đại diện</h2><p>Để mọi tương tác mang dấu ấn của bạn.</p></div><span class="section-number">03 /</span></div><form action="<?= e(url('profile.php?tab=avatar')) ?>" method="post" enctype="multipart/form-data" id="avatar-form"><?= csrf_field() ?><input type="hidden" name="action" value="avatar_upload"><input type="hidden" name="MAX_FILE_SIZE" value="2097152"><div class="avatar-upload-layout"><div class="avatar-stage"><img id="avatar-preview" class="avatar avatar-preview" src="<?= e(avatar_url($user)) ?>" width="180" height="180" alt="Xem trước ảnh đại diện"><span class="small muted">Ảnh xem trước</span></div><div><label class="upload-zone" for="avatar-file"><?= icon('upload') ?><strong>Chọn ảnh từ thiết bị</strong><span>JPG, PNG hoặc WebP · Tối đa 2 MB</span><input id="avatar-file" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required aria-describedby="avatar-hint"></label><p class="small muted" id="avatar-hint">Ảnh được cắt vuông từ giữa và lưu ở kích thước 512 × 512 px. Chọn ảnh ít nhất 32 × 32 px, mỗi cạnh không quá 4096 px, tối đa 8 triệu điểm ảnh.</p><p class="field-error" id="avatar-client-error" role="alert" hidden></p><p id="avatar-filename" class="small muted" aria-live="polite">Chưa chọn ảnh mới.</p></div></div><div class="form-actions"><button class="button button-primary" type="submit"><?= icon('check') ?> Lưu ảnh đại diện</button></div></form><?php if ($user['avatar_path']): ?><form class="remove-avatar-form" action="<?= e(url('profile.php?tab=avatar')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="avatar_remove"><button class="text-button danger-text" type="submit">Xóa ảnh, dùng ảnh mặc định</button></form><?php endif; ?></div><div class="tip-card"><?= icon('image') ?><div><strong>Chọn một bức ảnh rõ nét.</strong><p>Ảnh chân dung hoặc biểu tượng yêu thích sẽ giúp bạn dễ nhận diện hơn.</p></div></div>
<?php endif; ?>
</section></div>
<?php page_footer(); ?>
