<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
post_only();
verify_csrf();
clear_auth();
flash('success', 'Bạn đã đăng xuất.');
redirect('login.php');
