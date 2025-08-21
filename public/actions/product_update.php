<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../admin/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ../admin/products.php'); exit; }
if (!csrf_verify()) { header('Location: ../admin/products.php?err=csrf'); exit; }

$id    = (int)($_POST['product_id'] ?? 0);
$name  = trim($_POST['name'] ?? '');
$subtitle = trim($_POST['subtitle'] ?? '');
$desc  = trim($_POST['description'] ?? '');
$price = trim($_POST['price'] ?? '');
$cmp   = trim($_POST['compare_at_price'] ?? '');
$rel   = trim($_POST['release_date'] ?? '');
$pop   = (int)($_POST['popularity'] ?? 0);
$cat   = trim($_POST['category_slug'] ?? '');
$plats = $_POST['platforms'] ?? [];
$gens  = $_POST['genres'] ?? [];
$img   = trim($_POST['image_url'] ?? '');
$qty   = (int)($_POST['quantity'] ?? 0); // <-- 1. DODANA VARIJABLA

if ($id <= 0 || $name === '' || $cat === '' || $price === '' || !is_numeric($price)) {
  header('Location: ../admin/product_edit.php?id='.$id.'&err=validation'); exit;
}

// Verify product exists
$exists = $mysqli->prepare('SELECT 1 FROM products WHERE id = ?'); $exists->bind_param('i',$id); $exists->execute();
if (!$exists->get_result()->fetch_row()) { $exists->close(); header('Location: ../admin/products.php?err=not+found'); exit; }
$exists->close();

// Resolve category id
$stmt = $mysqli->prepare('SELECT id FROM categories WHERE slug = ? LIMIT 1');
$stmt->bind_param('s', $cat); $stmt->execute(); $stmt->bind_result($cid); $stmt->fetch(); $stmt->close();
if (!$cid) { header('Location: ../admin/product_edit.php?id='.$id.'&err=bad+category'); exit; }

$mysqli->begin_transaction();
try {
  // Update product (allow NULL for compare_at_price & release_date)
  $cmp_null = ($cmp === '') ? null : $cmp;
  $rel_null = ($rel === '') ? null : $rel;

  // 2. DODAN 'quantity=?' U SQL NAREDBU
  $sql = 'UPDATE products
          SET category_id=?, name=?, subtitle=?, description=?, price=?, compare_at_price=?, release_date=?, popularity=?, image_url=?, quantity=?
          WHERE id=?';
  $stmt = $mysqli->prepare($sql);
  // 3. DODAN 'i' ZA TIP I $qty VARIJABLA U BIND_PARAM
  $stmt->bind_param('issssssisi i',
    $cid, $name, $subtitle, $desc,
    $price, $cmp_null, $rel_null, $pop, $img, $qty, $id
  );
  $stmt->execute(); $stmt->close();

  // Reset platform links
  $del = $mysqli->prepare('DELETE FROM product_platform WHERE product_id = ?');
  $del->bind_param('i', $id); $del->execute(); $del->close();
  if (!empty($plats)) {
    $ins = $mysqli->prepare('INSERT INTO product_platform (product_id, platform_id)
                             SELECT ?, id FROM platforms WHERE slug = ?');
    foreach ((array)$plats as $slug) { $slug = (string)$slug; $ins->bind_param('is', $id, $slug); $ins->execute(); }
    $ins->close();
  }

  // Reset genre links
  $del = $mysqli->prepare('DELETE FROM product_genre WHERE product_id = ?');
  $del->bind_param('i', $id); $del->execute(); $del->close();
  if (!empty($gens)) {
    $ins = $mysqli->prepare('INSERT INTO product_genre (product_id, genre_id)
                             SELECT ?, id FROM genres WHERE slug = ?');
    foreach ((array)$gens as $slug) { $slug = (string)$slug; $ins->bind_param('is', $id, $slug); $ins->execute(); }
    $ins->close();
  }

  $mysqli->commit();
  header('Location: ../admin/products.php?updated=1'); exit;
} catch (Throwable $e) {
  $mysqli->rollback();
  header('Location: ../admin/product_edit.php?id='.$id.'&err='.urlencode('Update failed')); exit;
}