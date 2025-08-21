<?php
require __DIR__ . '/../includes/init.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !csrf_verify()) { header('Location: ../checkout.php'); exit; }
$cart = $_SESSION['cart'] ?? []; if (!$cart) { flash('error','Your cart is empty.'); header('Location: ../cart.php'); exit; }

$name = trim($_POST['full_name'] ?? '');
$addr = trim($_POST['address'] ?? '');
$city = trim($_POST['city'] ?? '');
$zip  = trim($_POST['zip'] ?? '');
if (!$name || !$addr || !$city || !$zip) { flash('error','Please fill out shipping details.'); header('Location: ../checkout.php'); exit; }

$mysqli->begin_transaction();
try {
  // --- AŽURIRANA LOGIKA ZA SPREMANJE NARUDŽBE ---
  $coupon = $_SESSION['coupon'] ?? null;

  // 1. Izračunaj totale PONOVO na serveru za sigurnost
  $subtotal = 0.0;
  foreach ($cart as $item) {
      $subtotal += ($item['price'] ?? 0) * ($item['qty'] ?? 0);
  }
  $discount = 0;
  $coupon_code = null;
  if ($coupon) {
      $coupon_code = $coupon['code'];
      if ($coupon['discount_type'] === 'percentage') {
          $discount = $subtotal * ($coupon['value'] / 100);
      } else {
          $discount = $coupon['value'];
      }
      $discount = min($discount, $subtotal);
  }
  $shipping_cost = ($subtotal > 0 && $subtotal < 50) ? 4.99 : 0.00;
  $grand_total = $subtotal - $discount + $shipping_cost;

  // 2. Spremi narudžbu s novim podacima o kuponu
  $status = 'pending'; 
  $user_id = $_SESSION['user_id'] ?? null;

  $stmt = $mysqli->prepare(
      'INSERT INTO orders (user_id, full_name, address, city, zip, status, total, coupon_code, discount_amount) 
       VALUES (?,?,?,?,?,?,?,?,?)'
  );
  $stmt->bind_param('isssssdsd', $user_id, $name, $addr, $city, $zip, $status, $grand_total, $coupon_code, $discount);
  $stmt->execute(); 
  $orderId = $stmt->insert_id; 
  $stmt->close();

  // 3. Spremi stavke narudžbe (ovo ostaje isto)
  $ins = $mysqli->prepare('INSERT INTO order_items (order_id, product_id, name, price, qty) VALUES (?,?,?,?,?)');
  foreach ($cart as $it) {
    $pid = (int)$it['id']; $nm = $it['name']; $pr = (float)$it['price']; $q = (int)$it['qty'];
    $ins->bind_param('iisdi', $orderId, $pid, $nm, $pr, $q); $ins->execute();
  }
  $ins->close();

  // 4. Stari UPDATE totala više nije potreban jer ga spremamo odmah u INSERT

  $mysqli->commit();

  // 5. Očisti košaricu i kupon iz sesije
  unset($_SESSION['cart']);
  unset($_SESSION['coupon']); 

  flash('success','Order placed! #' . $orderId);
  header('Location: ../index.php'); exit;

} catch (Throwable $e) {
  $mysqli->rollback();
  // Logiraj stvarnu grešku za sebe
  error_log('Checkout failed: ' . $e->getMessage());
  flash('error','Checkout failed. Please try again.');
  header('Location: ../checkout.php'); exit;
}