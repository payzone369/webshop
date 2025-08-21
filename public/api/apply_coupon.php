<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// CORS zaglavlja za AJAX
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, X-CSRF-Token");
header("Access-Control-Allow-Methods: POST, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { exit(0); }

require __DIR__ . '/../includes/init.php';

// Pomoćna funkcija za izračun
function calculate_cart_state(array $cart, ?array $coupon): array {
    $subtotal = 0.0;
    $itemCount = 0;
    foreach ($cart as $item) {
        $subtotal += ($item['price'] ?? 0) * ($item['qty'] ?? 0);
        $itemCount += $item['qty'] ?? 0;
    }

    $discount = 0;
    if ($coupon) {
        if ($coupon['discount_type'] === 'percentage') {
            $discount = $subtotal * ($coupon['value'] / 100);
        } else {
            $discount = $coupon['value'];
        }
        $discount = min($discount, $subtotal);
    }

    $shippingCost = ($subtotal > 0 && $subtotal < 50) ? 4.99 : 0.00;
    $grandTotal = $subtotal - $discount + $shippingCost;

    // --- ISPRAVAK: Vraćamo podatke u camelCase formatu ---
    return [
        'subtotal' => $subtotal,
        'discount' => $discount,
        'shippingCost' => $shippingCost,
        'grandTotal' => $grandTotal,
        'itemCount' => $itemCount,
        'coupon' => $coupon
    ];
}

$data = json_decode(file_get_contents('php://input'), true);
$coupon_code = strtoupper(trim($data['coupon_code'] ?? ''));

if (empty($coupon_code)) {
    unset($_SESSION['coupon']);
    $cart_state = calculate_cart_state($_SESSION['cart'] ?? [], null);
    echo json_encode(['success' => true, 'message' => 'Kupon uklonjen.', 'cart' => $cart_state]);
    exit;
}

// Provjere za kupon ostaju iste...
$stmt = $mysqli->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1");
$stmt->bind_param('s', $coupon_code);
$stmt->execute();
$coupon = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$coupon) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Uneseni kupon nije važeći.']);
    exit;
}
if ($coupon['uses'] >= $coupon['max_uses']) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Ovaj kupon je iskorišten maksimalan broj puta.']);
    exit;
}
if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < time()) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Ovaj kupon je istekao.']);
    exit;
}

// Ako su sve provjere prošle, kupon je ispravan
$_SESSION['coupon'] = $coupon;
$cart_state = calculate_cart_state($_SESSION['cart'] ?? [], $coupon);

echo json_encode([
    'success' => true,
    'message' => 'Kupon "' . e($coupon['code']) . '" uspješno primijenjen!',
    'cart' => $cart_state
]);