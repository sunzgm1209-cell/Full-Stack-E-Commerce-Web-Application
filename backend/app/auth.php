<?php
declare(strict_types=1);

function clear_auth(): void
{
    unset($_SESSION['user_id'], $_SESSION['auth_version'], $_SESSION['last_seen'], $_SESSION['temporary_password'], $_SESSION['cart_token']);
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function sign_in(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['auth_version'] = (int) $user['session_version'];
    $_SESSION['last_seen'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $user = one('SELECT * FROM users WHERE id = ?', [(int) $_SESSION['user_id']]);
    $expired = time() - (int) ($_SESSION['last_seen'] ?? 0) > $GLOBALS['config']['idle_timeout'];
    if (!$user || $user['status'] !== 'active' || (int) $user['session_version'] !== (int) ($_SESSION['auth_version'] ?? 0) || $expired) {
        clear_auth();
        flash('warning', 'Phiên đăng nhập đã kết thúc hoặc tài khoản đã được cập nhật. Vui lòng đăng nhập lại.');
        return null;
    }
    $_SESSION['last_seen'] = time();
    return $user;
}

function require_user(bool $allow_password_change = false): array
{
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    if ((int) $user['must_change_password'] && !$allow_password_change) {
        redirect('profile.php?tab=security');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_user();
    if ($user['role'] !== 'admin') {
        abort_page(403, 'Bạn không có quyền truy cập', 'Chỉ quản trị viên mới được quản lý tài khoản người dùng.');
    }
    return $user;
}

function locked_actor(int $id): array
{
    $user = one('SELECT * FROM users WHERE id = ? FOR UPDATE', [$id]);
    if (!$user || $user['status'] !== 'active' || (int) $user['session_version'] !== (int) ($_SESSION['auth_version'] ?? 0)) {
        throw new DomainException('Phiên đăng nhập đã thay đổi. Vui lòng đăng nhập lại.');
    }
    return $user;
}

function login_bucket(string $email): string
{
    return hash('sha256', mb_strtolower($email) . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'cli'));
}

function login_user(string $email, string $password): bool
{
    $bucket = login_bucket($email);
    return transaction(function () use ($email, $password, $bucket) {
        run('INSERT IGNORE INTO login_attempts (bucket, attempts, window_started) VALUES (?, 0, UTC_TIMESTAMP())', [$bucket]);
        $attempt = one('SELECT * FROM login_attempts WHERE bucket = ? FOR UPDATE', [$bucket]);
        if ($attempt['blocked_until'] && strtotime($attempt['blocked_until'] . ' UTC') > time()) {
            return false;
        }
        if (strtotime($attempt['window_started'] . ' UTC') < time() - 900) {
            run('UPDATE login_attempts SET attempts = 0, window_started = UTC_TIMESTAMP(), blocked_until = NULL WHERE bucket = ?', [$bucket]);
            $attempt['attempts'] = 0;
        }
        $user = one('SELECT * FROM users WHERE email = ? FOR UPDATE', [mb_strtolower($email)]);
        // Same bcrypt work for an unknown email; no account existence is disclosed.
        $dummy = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $valid = password_verify($password, $user['password_hash'] ?? $dummy);
        if (!$user || !$valid || $user['status'] !== 'active') {
            $count = (int) $attempt['attempts'] + 1;
            run('UPDATE login_attempts SET attempts = ?, blocked_until = ? WHERE bucket = ?', [$count, $count >= 5 ? gmdate('Y-m-d H:i:s', time() + 900) : null, $bucket]);
            return false;
        }
        run('DELETE FROM login_attempts WHERE bucket = ?', [$bucket]);
        run('UPDATE users SET last_login_at = UTC_TIMESTAMP() WHERE id = ?', [$user['id']]);
        sign_in($user);
        return true;
    });
}
