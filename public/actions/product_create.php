<?php
require __DIR__ . '/../includes/init.php'; // gives $mysqli, csrf_input(), e()
require __DIR__ . '/../admin/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ../admin/product_new.php'); exit; }
if (!csrf_verify()) { header('Location: ../admin/product_new.php?err=csrf'); exit; }

// gather & sanitize
$name   = trim($_POST['name'] ?? '');
$subtitle = trim($_POST['subtitle'] ?? '');
$desc   = trim($_POST['description'] ?? '');
$price  = trim($_POST['price'] ?? '');
$cmp    = trim($_POST['compare_at_price'] ?? '');
$rel    = trim($_POST['release_date'] ?? '');
$pop    = (int)($_POST['popularity'] ?? 0);
$cat    = trim($_POST['category_slug'] ?? '');
$plats  = $_POST['platforms'] ?? [];
$gens   = $_POST['genres'] ?? [];
$qty    = (int)($_POST['quantity'] ?? 0); // <-- 1. DODANA VARIJABLA

if ($name === '' || $cat === '' || $price === '' || !is_numeric($price)) {
  header('Location: ../admin/product_new.php?err=validation'); exit;
}

$mysqli->begin_transaction();
try {
  // category id by slug
  $stmt = $mysqli->prepare('SELECT id FROM categories WHERE slug = ? LIMIT 1');
  $stmt->bind_param('s', $cat);
  $stmt->execute();
  $cid = null; $stmt->bind_result($cid); $stmt->fetch(); $stmt->close();
  if (!$cid) throw new Exception('Invalid category');

  // insert product
  // 2. DODAN 'quantity' U SQL NAREDBU
  $sql = 'INSERT INTO products (category_id,name,subtitle,description,price,compare_at_price,release_date,popularity,image_url,quantity)
          VALUES (?,?,?,?,?,?,?,?,?,?)';
  $stmt = $mysqli->prepare($sql);
  // Use "s" for decimals so NULL is allowed. Convert empty strings to NULL.
  $cmp_null = ($cmp === '') ? null : $cmp;
  $rel_null = ($rel === '') ? null : $rel;
  $img = trim($_POST['image_url'] ?? '');
  // 3. DODAN 'i' ZA TIP I $qty VARIJABLA U BIND_PARAM
  $stmt->bind_param('issssssisi',
    $cid, $name, $subtitle, $desc,
    $price, $cmp_null, $rel_null, $pop, $img, $qty
  );
  $stmt->execute();
  $pid = $stmt->insert_id ?: $mysqli->insert_id;
  $stmt->close();

  // link platforms
  if (!empty($plats)) {
    $ins = $mysqli->prepare('INSERT INTO product_platform (product_id, platform_id)
                             SELECT ?, id FROM platforms WHERE slug = ?');
    foreach ($plats as $slug) { $slug = (string)$slug; $ins->bind_param('is', $pid, $slug); $ins->execute(); }
    $ins->close();
  }
  // link genres
  if (!empty($gens)) {
    $ins = $mysqli->prepare('INSERT INTO product_genre (product_id, genre_id)
                             SELECT ?, id FROM genres WHERE slug = ?');
    foreach ($gens as $slug) { $slug = (string)$slug; $ins->bind_param('is', $pid, $slug); $ins->execute(); }
    $ins->close();
  }

  $mysqli->commit();
  header('Location: ../admin/products.php?created=1'); exit;
} catch (Throwable $e) {
  $mysqli->rollback();
  header('Location: ../admin/product_new.php?err=' . urlencode('Create failed')); exit;
}