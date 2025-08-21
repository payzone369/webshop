<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../includes/init.php';

// 1. Verify Request Method and CSRF Token
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$hdr = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!$hdr || !isset($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $hdr)) {
    http_response_code(419); // Authentication Timeout (common for CSRF issues)
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

// 2. Decode Input Data
$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: [];
$action = $data['action'] ?? '';

// Initialize cart if it doesn't exist
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// 3. Perform Action based on input
switch ($action) {
    case 'update':
        $id = isset($data['product_id']) ? (int)$data['product_id'] : 0;
        $qty = isset($data['qty']) ? (int)$data['qty'] : 0;
        if ($id > 0 && isset($_SESSION['cart'][$id])) {
            if ($qty > 0 && $qty <= 99) {
                $_SESSION['cart'][$id]['qty'] = $qty;
            } else {
                // If quantity is 0 or less, remove the item
                unset($_SESSION['cart'][$id]);
            }
        }
        break;

    case 'remove':
        $id = isset($data['product_id']) ? (int)$data['product_id'] : 0;
        if ($id > 0 && isset($_SESSION['cart'][$id])) {
            unset($_SESSION['cart'][$id]);
        }
        break;

    case 'clear':
        $_SESSION['cart'] = [];
        break;

    default:
        http_response_code(400); // Bad Request
        echo json_encode(['success' => false, 'error' => 'Invalid action specified']);
        exit;
}

// 4. Calculate New Cart State and Respond
$cart = $_SESSION['cart'];
$subtotal = 0.0;
$total_items = 0;

foreach ($cart as $item) {
    $subtotal += ($item['price'] ?? 0) * ($item['qty'] ?? 0);
    $total_items += $item['qty'] ?? 0;
}

$shipping_cost = ($subtotal > 0 && $subtotal < 50) ? 4.99 : 0.00;
$grand_total = $subtotal + $shipping_cost;

echo json_encode([
    'success' => true,
    'cart' => [
        'items' => array_values($cart), // Return cart as a simple array
        'itemCount' => $total_items,
        'subtotal' => $subtotal,
        'shippingCost' => $shipping_cost,
        'grandTotal' => $grand_total,
    ]
]);
