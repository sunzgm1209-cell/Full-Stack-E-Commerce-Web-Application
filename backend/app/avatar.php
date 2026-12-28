<?php
declare(strict_types=1);

function avatar_file(?string $name): ?string
{
    if (!$name || !preg_match('/\A[a-f0-9]{32}\.png\z/', $name)) {
        return null;
    }
    return $GLOBALS['config']['storage_path'] . '/avatars/' . $name;
}

function delete_avatar_file(?string $name): void
{
    $path = avatar_file($name);
    if ($path && is_file($path) && !unlink($path)) {
        error_log('Gearbyte: unable to delete obsolete avatar.');
    }
}

function create_avatar(array $file): string
{
    if (!function_exists('imagecreatefromstring')) {
        throw new DomainException('Server cần bật extension GD trong php.ini để xử lý ảnh.');
    }
    if (!isset($file['error']) || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new DomainException('Chưa nhận được ảnh hoặc ảnh vượt giới hạn upload của server. Hãy chọn lại ảnh.');
    }
    if (!isset($file['tmp_name'], $file['size']) || !is_string($file['tmp_name']) || !is_uploaded_file($file['tmp_name']) || $file['size'] < 1 || $file['size'] > 2 * 1024 * 1024) {
        throw new DomainException('Ảnh phải có dung lượng từ 1 byte đến 2 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $dimensions = @getimagesize($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || !$dimensions || ($dimensions['mime'] ?? '') !== $mime) {
        throw new DomainException('Chỉ chấp nhận nội dung ảnh JPG, PNG hoặc WebP hợp lệ.');
    }
    [$width, $height] = $dimensions;
    if ($width < 32 || $height < 32 || $width > 4096 || $height > 4096 || $width * $height > 8000000) {
        throw new DomainException('Ảnh cần ít nhất 32 × 32 px, mỗi cạnh tối đa 4096 px và không quá 8 triệu điểm ảnh.');
    }
    $source = @imagecreatefromstring(file_get_contents($file['tmp_name']));
    if (!$source) {
        throw new DomainException('Không giải mã được ảnh. Vui lòng chọn tệp ảnh khác.');
    }
    $canvas = imagecreatetruecolor(512, 512);
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 255, 255, 255, 127));
    $edge = min($width, $height);
    imagecopyresampled($canvas, $source, 0, 0, (int) floor(($width - $edge) / 2), (int) floor(($height - $edge) / 2), 512, 512, $edge, $edge);
    $directory = $GLOBALS['config']['storage_path'] . '/avatars';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        imagedestroy($source);
        imagedestroy($canvas);
        throw new DomainException('Không tạo được thư mục ảnh. Kiểm tra quyền ghi storage/avatars.');
    }
    $name = bin2hex(random_bytes(16)) . '.png';
    $path = avatar_file($name);
    $handle = @fopen($path, 'xb');
    $ok = $handle && imagepng($canvas, $handle, 6);
    if ($handle) {
        fclose($handle);
    }
    imagedestroy($source);
    imagedestroy($canvas);
    if (!$ok) {
        delete_avatar_file($name);
        throw new DomainException('Không lưu được ảnh. Kiểm tra quyền ghi của thư mục storage/avatars.');
    }
    return $name;
}

function save_avatar(int $id, ?array $file): void
{
    $name = $file !== null ? create_avatar($file) : null;
    try {
        $old = transaction(function () use ($id, $name): ?string {
            $actor = locked_actor($id);
            if ((int) $actor['must_change_password']) {
                throw new DomainException('Hãy đổi mật khẩu tạm trước khi cập nhật ảnh đại diện.');
            }
            run('UPDATE users SET avatar_path = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?', [$name, $id]);
            audit($id, $id, $name ? 'avatar_uploaded' : 'avatar_removed');
            return $actor['avatar_path'];
        });
    } catch (Throwable $error) {
        delete_avatar_file($name);
        throw $error;
    }
    delete_avatar_file($old);
}

function avatar_url(array $user): string
{
    if (empty($user['avatar_path'])) {
        return url('assets/images/avatar-default.svg');
    }
    return url('avatar.php?id=' . (int) $user['id'] . '&v=' . rawurlencode($user['avatar_path']));
}
