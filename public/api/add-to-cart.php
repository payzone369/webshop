<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../includes/init.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
  http_response_code(405); echo json_encode(['success'=>false,'error'=>'Method not allowed']); exit;
}
$hdr = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!$hdr || !isset($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $hdr)) {
  http_response_code(419); echo json_encode(['success'=>false,'error'=>'Invalid CSRF token']); exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: [];
$id   = isset($data['product_id']) ? (int)$data['product_id'] : 0;
$qty  = isset($data['qty']) ? max(1, (int)$data['qty']) : 1;
if ($id <= 0) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Invalid product id']); exit; }

// Lookup product via MySQLi
$stmt = $mysqli->prepare('SELECT id, name, price, image_url FROM products WHERE id=? LIMIT 1');
$stmt->bind_param('i', $id); $stmt->execute();
$p = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$p) { http_response_code(404); echo json_encode(['success'=>false,'error'=>'Product not found']); exit; }

// Session cart
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) $_SESSION['cart'] = [];
if (isset($_SESSION['cart'][$id])) $_SESSION['cart'][$id]['qty'] += $qty;
else $_SESSION['cart'][$id] = ['id'=>$p['id'],'name'=>$p['name'],'price'=>(float)$p['price'],'img'=>$p['image_url'],'qty'=>$qty];

$cnt = 0; foreach ($_SESSION['cart'] as $it) $cnt += (int)$it['qty'];
echo json_encode(['success'=>true,'cartItemCount'=>$cnt,'added'=>['id'=>$p['id'],'name'=>$p['name'],'qty'=>$qty]]);
