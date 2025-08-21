<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../admin/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ../admin/products.php'); exit; }
if (!csrf_verify()) { header('Location: ../admin/products.php?err=csrf'); exit; }

$id = (int)($_POST['product_id'] ?? 0);
if ($id <= 0) { header('Location: ../admin/products.php?err=bad+id'); exit; }

try {
  $stmt = $mysqli->prepare('DELETE FROM products WHERE id = ?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  if ($stmt->affected_rows < 1) throw new Exception('Not deleted');
  $stmt->close();
  header('Location: ../admin/products.php?deleted=1'); exit;
} catch (Throwable $e) {
  // FK RESTRICT (order_items) or other issue
  header('Location: ../admin/products.php?err=' . urlencode('Cannot delete (in use).')); exit;
}
