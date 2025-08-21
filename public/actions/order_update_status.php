<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../admin/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    header('Location: ../admin/orders.php?err=csrf'); exit;
}

$order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$new_status = $_POST['status'] ?? '';
$allowed_statuses = ['pending', 'paid', 'shipped', 'cancelled'];

if (!$order_id || !in_array($new_status, $allowed_statuses)) {
    header('Location: ../admin/orders.php?err=validation'); exit;
}

// Dohvati trenutni status i da li narudžba ima kupon
$stmt = $mysqli->prepare("SELECT status, coupon_code FROM orders WHERE id = ?");
$stmt->bind_param('i', $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$current_status = $order['status'];
$coupon_code_used = $order['coupon_code']; // Pretpostavljamo da imate 'coupon_code' kolonu
$stmt->close();

$mysqli->begin_transaction();
try {
    // Ažuriraj status narudžbe
    $update_order_stmt = $mysqli->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $update_order_stmt->bind_param('si', $new_status, $order_id);
    $update_order_stmt->execute();
    $update_order_stmt->close();

    // Smanjivanje zaliha (postojeća logika)
    $should_reduce_stock = in_array($new_status, ['paid', 'shipped']) && !in_array($current_status, ['paid', 'shipped']);
    if ($should_reduce_stock) {
        $items_stmt = $mysqli->prepare("SELECT product_id, qty FROM order_items WHERE order_id = ?");
        $items_stmt->bind_param('i', $order_id);
        $items_stmt->execute();
        $order_items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $items_stmt->close();

        $reduce_stock_stmt = $mysqli->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
        foreach ($order_items as $item) {
            $reduce_stock_stmt->bind_param('ii', $item['qty'], $item['product_id']);
            $reduce_stock_stmt->execute();
        }
        $reduce_stock_stmt->close();
    }
    
    // ================= NOVI DIO: Ažuriranje kupona =================
    // Ako se status mijenja u 'paid' ili 'shipped' i ako je kupon korišten
    if ($should_reduce_stock && !empty($coupon_code_used)) {
        $update_coupon_stmt = $mysqli->prepare("UPDATE coupons SET uses = uses + 1 WHERE code = ?");
        $update_coupon_stmt->bind_param('s', $coupon_code_used);
        $update_coupon_stmt->execute();
        $update_coupon_stmt->close();
    }
    // ==============================================================

    $mysqli->commit();
} catch (Throwable $e) {
    $mysqli->rollback();
    header('Location: ../admin/order_details.php?id=' . $order_id . '&err=update_failed');
    exit;
}

header('Location: ../admin/order_details.php?id=' . $order_id . '&updated=1');
exit;