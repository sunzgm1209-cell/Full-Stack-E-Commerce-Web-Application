<?php
declare(strict_types=1);

function profile_errors(array $values): array
{
    $errors = [];
    $name = $values['display_name'] ?? '';
    if (mb_strlen($name) < 2 || mb_strlen($name) > 80 || preg_match('/[\x00-\x1F\x7F]/u', $name)) {
        $errors['display_name'] = 'Họ tên phải có 2–80 ký tự, không chứa ký tự điều khiển.';
    }
    if (mb_strlen($values['email'] ?? '') > 190 || !filter_var($values['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Email không hợp lệ hoặc dài quá 190 ký tự.';
    }
    if (!empty($values['phone']) && !preg_match('/\A(?:0[35789][0-9]{8}|\+84[35789][0-9]{8})\z/', $values['phone'])) {
        $errors['phone'] = 'Nhập số điện thoại Việt Nam hợp lệ, ví dụ 0901234567.';
    }
    if (mb_strlen($values['address'] ?? '') > 255) {
        $errors['address'] = 'Địa chỉ tối đa 255 ký tự.';
    }
    if (mb_strlen($values['bio'] ?? '') > 500) {
        $errors['bio'] = 'Giới thiệu tối đa 500 ký tự.';
    }
    if (!empty($values['birthday'])) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $values['birthday']);
        if (!$date || $date->format('Y-m-d') !== $values['birthday'] || $date->format('Y-m-d') < '1900-01-01' || $date > new DateTimeImmutable('today')) {
            $errors['birthday'] = 'Ngày sinh phải hợp lệ, từ năm 1900 đến ngày hiện tại.';
        }
    }
    return $errors;
}

function password_error(string $password): ?string
{
    if (mb_strlen($password) < 10 || mb_strlen($password) > 64 || strlen($password) > 72 || strpos($password, "\0") !== false || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Mật khẩu cần 10–64 ký tự (tối đa 72 byte), có chữ hoa, chữ thường và số.';
    }
    return null;
}

function hash_password(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function register_account(string $name, string $email, string $phone, string $password): void
{
    $errors = profile_errors([
        'display_name' => $name,
        'email' => $email,
        'phone' => $phone,
        'address' => '',
        'bio' => '',
    ]);
    $password_message = password_error($password);
    if ($errors) {
        throw new DomainException(reset($errors));
    }
    if ($password_message) {
        throw new DomainException($password_message);
    }
    try {
        run("INSERT INTO users (display_name, email, password_hash, phone, role, status) VALUES (?, ?, ?, ?, 'member', 'active')", [$name, mb_strtolower($email), hash_password($password), $phone]);
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') {
            throw new DomainException('Email này đã được đăng ký.');
        }
        throw $error;
    }
    $user = one('SELECT * FROM users WHERE email = ?', [mb_strtolower($email)]);
    if (!$user) {
        throw new RuntimeException('Không thể tải thông tin tài khoản mới.');
    }
    sign_in($user);
}

function update_profile(int $id, array $values, string $password): void
{
    transaction(function () use ($id, $values, $password): void {
        $actor = locked_actor($id);
        if ((int) $actor['must_change_password']) {
            throw new DomainException('Hãy đổi mật khẩu tạm trước khi cập nhật hồ sơ.');
        }
        if (mb_strtolower($actor['email']) !== mb_strtolower($values['email']) && !password_verify($password, $actor['password_hash'])) {
            throw new DomainException('Cần nhập đúng mật khẩu hiện tại để đổi email.');
        }
        if (one('SELECT id FROM users WHERE email = ? AND id <> ?', [$values['email'], $id])) {
            throw new DomainException('Email này đã được sử dụng. Vui lòng chọn email khác.');
        }
        try {
            run('UPDATE users SET display_name = ?, email = ?, phone = ?, address = ?, birthday = ?, bio = ? WHERE id = ?', [$values['display_name'], mb_strtolower($values['email']), $values['phone'], $values['address'], $values['birthday'] ?: null, $values['bio'], $id]);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                throw new DomainException('Email này đã được sử dụng. Vui lòng chọn email khác.');
            }
            throw $error;
        }
        audit($id, $id, 'profile_updated');
    });
}

function change_password(int $id, string $current, string $next, string $confirmation): void
{
    $error = password_error($next);
    if ($error) {
        throw new DomainException($error);
    }
    if (!hash_equals($next, $confirmation)) {
        throw new DomainException('Xác nhận mật khẩu chưa khớp.');
    }
    $version = transaction(function () use ($id, $current, $next): int {
        $actor = locked_actor($id);
        if (!password_verify($current, $actor['password_hash'])) {
            throw new DomainException('Mật khẩu hiện tại chưa đúng.');
        }
        if (password_verify($next, $actor['password_hash'])) {
            throw new DomainException('Mật khẩu mới phải khác mật khẩu hiện tại.');
        }
        run('UPDATE users SET password_hash = ?, must_change_password = 0, session_version = session_version + 1, password_changed_at = UTC_TIMESTAMP() WHERE id = ?', [hash_password($next), $id]);
        audit($id, $id, 'password_changed');
        return (int) $actor['session_version'] + 1;
    });
    // Keep this browser signed in; invalidate every other existing session.
    session_regenerate_id(true);
    $_SESSION['auth_version'] = $version;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function admin_user_action(int $actor_id, int $target_id, string $action, string $password): ?string
{
    if (!in_array($action, ['lock', 'unlock', 'reset'], true)) {
        throw new DomainException('Thao tác không hợp lệ.');
    }
    if ($actor_id === $target_id) {
        throw new DomainException('Không thể khóa hoặc reset tài khoản đang đăng nhập. Hãy đổi mật khẩu tại trang cá nhân.');
    }
    return transaction(function () use ($actor_id, $target_id, $action, $password): ?string {
        // Serialize admin status changes to preserve at least one active admin.
        $admins = run("SELECT id, status FROM users WHERE role = 'admin' ORDER BY id FOR UPDATE")->fetchAll();
        $actor = locked_actor($actor_id);
        if ($actor['role'] !== 'admin' || (int) $actor['must_change_password']) {
            throw new DomainException('Bạn không có quyền thực hiện thao tác này.');
        }
        $target = one('SELECT * FROM users WHERE id = ? FOR UPDATE', [$target_id]);
        if (!$target) {
            throw new DomainException('Không tìm thấy người dùng.');
        }
        if ($action === 'lock') {
            if ($target['status'] === 'locked') {
                throw new DomainException('Tài khoản đã bị khóa trước đó.');
            }
            $active_admins = count(array_filter($admins, function (array $row): bool { return $row['status'] === 'active'; }));
            if ($target['role'] === 'admin' && $active_admins <= 1) {
                throw new DomainException('Không thể khóa quản trị viên hoạt động cuối cùng.');
            }
            run("UPDATE users SET status = 'locked', locked_at = UTC_TIMESTAMP(), session_version = session_version + 1 WHERE id = ?", [$target_id]);
            audit($actor_id, $target_id, 'account_locked');
            return null;
        }
        if ($action === 'unlock') {
            if ($target['status'] !== 'locked') {
                throw new DomainException('Tài khoản đang hoạt động, không cần mở khóa.');
            }
            run("UPDATE users SET status = 'active', locked_at = NULL, session_version = session_version + 1 WHERE id = ?", [$target_id]);
            audit($actor_id, $target_id, 'account_unlocked');
            return null;
        }
        if (!password_verify($password, $actor['password_hash'])) {
            throw new DomainException('Mật khẩu quản trị viên chưa đúng.');
        }
        $temporary = 'Gb!' . bin2hex(random_bytes(6)) . 'A9';
        run('UPDATE users SET password_hash = ?, must_change_password = 1, password_changed_at = UTC_TIMESTAMP(), session_version = session_version + 1 WHERE id = ?', [hash_password($temporary), $target_id]);
        audit($actor_id, $target_id, 'password_reset_by_admin');
        // Plaintext is returned once, never stored in MySQL or logs.
        return $temporary;
    });
}

function search_users(string $keyword, string $status, string $role, int $page): array
{
    $conditions = ['1 = 1'];
    $params = [];
    if ($keyword !== '') {
        $like = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $conditions[] = "(display_name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!')";
        $params = [$like, $like, $like];
    }
    if (in_array($status, ['active', 'locked'], true)) {
        $conditions[] = 'status = ?';
        $params[] = $status;
    }
    if (in_array($role, ['admin', 'member'], true)) {
        $conditions[] = 'role = ?';
        $params[] = $role;
    }
    $where = implode(' AND ', $conditions);
    $total = (int) one('SELECT COUNT(*) AS total FROM users WHERE ' . $where, $params)['total'];
    $pages = max(1, (int) ceil($total / 8));
    $page = min(max(1, $page), $pages);
    $query = db()->prepare('SELECT id, display_name, email, phone, role, status, avatar_path, updated_at, created_at, last_login_at, must_change_password FROM users WHERE ' . $where . ' ORDER BY id DESC LIMIT ? OFFSET ?');
    foreach ($params as $index => $value) {
        $query->bindValue($index + 1, $value, PDO::PARAM_STR);
    }
    $query->bindValue(count($params) + 1, 8, PDO::PARAM_INT);
    $query->bindValue(count($params) + 2, ($page - 1) * 8, PDO::PARAM_INT);
    $query->execute();
    return ['items' => $query->fetchAll(), 'total' => $total, 'pages' => $pages, 'page' => $page];
}
