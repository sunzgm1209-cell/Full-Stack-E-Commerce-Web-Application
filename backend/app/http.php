<?php
declare(strict_types=1);

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return $GLOBALS['base_path'] . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $messages = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        abort_page(419, 'Phiên thao tác đã hết hạn', 'Tải lại trang và thử lại. Dữ liệu chưa được thay đổi.');
    }
}

function text_input(string $name): string
{
    return isset($_POST[$name]) && is_string($_POST[$name]) ? trim($_POST[$name]) : '';
}

function password_input(string $name): string
{
    return isset($_POST[$name]) && is_string($_POST[$name]) ? $_POST[$name] : '';
}

function positive_id($value): ?int
{
    if (!is_scalar($value) || !preg_match('/\A[1-9][0-9]{0,9}\z/', (string) $value)) {
        return null;
    }
    return (int) $value;
}

function display_date(?string $value, bool $time = false): string
{
    if (!$value) {
        return 'Chưa có';
    }
    $date = new DateTimeImmutable($value, new DateTimeZone('UTC'));
    return $date->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format($time ? 'd/m/Y H:i' : 'd/m/Y');
}

function abort_page(int $status, string $title, string $message): void
{
    http_response_code($status);
    echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($title) . '</title><link rel="stylesheet" href="' . e(url('assets/css/app.css')) . '"></head><body><main class="error-page panel"><p class="eyebrow">GEARBYTE / ' . $status . '</p><h1>' . e($title) . '</h1><p>' . e($message) . '</p><a class="button" href="' . e(url('index.php')) . '">Về trang tài khoản</a></main></body></html>';
    exit;
}

function post_only(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        abort_page(405, 'Thao tác không hợp lệ', 'Hãy sử dụng biểu mẫu trên trang để thực hiện thao tác này.');
    }
}
