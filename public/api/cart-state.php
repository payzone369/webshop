<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../includes/init.php';
$cnt = 0; if (!empty($_SESSION['cart'])) foreach($_SESSION['cart'] as $it) $cnt += (int)$it['qty'];
echo json_encode(['count'=>$cnt]);
