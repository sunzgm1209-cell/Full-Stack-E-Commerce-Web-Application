<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
$cart = cart_id();
$count = (int) one('SELECT COALESCE(SUM(quantity), 0) AS total FROM cart_items WHERE cart_id = ?', [$cart])['total'];
echo json_encode(['csrf' => csrf_token(), 'count' => $count], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
