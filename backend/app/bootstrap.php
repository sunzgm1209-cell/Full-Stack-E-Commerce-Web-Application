<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
$config = require APP_ROOT . '/config/config.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
$base_path = $config['base_path'];
if ($base_path === null) {
    $base_path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    if (substr($base_path, -6) === '/admin') {
        $base_path = substr($base_path, 0, -6);
    }
    $base_path = $base_path === '/' || $base_path === '.' ? '' : rtrim($base_path, '/');
}
require __DIR__ . '/db.php';
require __DIR__ . '/http.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/users.php';
require __DIR__ . '/avatar.php';
require __DIR__ . '/store.php';
require __DIR__ . '/view.php';

if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.upload_progress.enabled', '0');
    $session_dir = $config['storage_path'] . '/sessions';
    if (!is_dir($session_dir) && !mkdir($session_dir, 0700, true) && !is_dir($session_dir)) {
        abort_page(503, 'Chưa chuẩn bị thư mục lưu trữ', 'Cấp quyền ghi cho thư mục storage theo README trước khi chạy.');
    }
    session_save_path($session_dir);
    session_name($config['session_name']);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $base_path ?: '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' blob: data:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    set_exception_handler(function (Throwable $error): void {
        // Keep diagnostics in server logs; never include SQL/passwords in HTML.
        error_log('Gearbyte: ' . get_class($error) . ': ' . $error->getMessage());
        abort_page(503, 'Chưa thể xử lý yêu cầu', 'Kiểm tra cấu hình MySQL và chạy bin/setup.php theo README. Nếu đã cài đặt, kiểm tra log của PHP rồi thử lại.');
    });
    // post_max_size may make both $_POST and $_FILES empty on an oversized upload.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        abort_page(413, 'Dữ liệu gửi lên quá lớn', 'Chọn ảnh tối đa 2 MB rồi thử lại.');
    }
}
