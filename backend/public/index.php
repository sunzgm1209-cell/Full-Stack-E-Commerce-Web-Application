<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$user = require_user();
redirect($user['role'] === 'admin' ? 'admin/index.php' : 'profile.php');
