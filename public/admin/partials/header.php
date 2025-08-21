<?php
  // Osigurava da je init.php učitan prije svega
  // Koristimo require_once da se ne učitava više puta
  require_once __DIR__ . '/../../includes/init.php';

  // Sigurnosna provjera - svaka stranica koja uključuje ovaj header
  // mora prvo uključiti _auth.php
  if (!defined('IS_ADMIN_PAGE')) {
    die('Greška: Sigurnosna provjera nije prošla.');
  }

  // Dohvaćanje imena trenutne stranice za aktivni link
  $current_page = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="hr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Admin Panel') ?> · ByteBazaar</title>
  <link rel="stylesheet" href="/project/public/assets/css/styles.css">
<link rel="stylesheet" href="/project/public/assets/css/admin.css">
</head>
<body class="admin-body">
  <div class="admin-layout">
    <aside class="admin-sidebar">
      <header class="sidebar-header">
        <a href="/project/public/index.php" class="logo">
            <svg aria-hidden="true" viewBox="0 0 32 32" class="logo-mark"><rect x="0" y="0" width="32" height="32" rx="8"></rect><path d="M9 15h14v2H9zM12 10h8v2h-8zM12 20h8v2h-8z" class="logo-glyph"></path></svg>
            <span class="logo-type">ByteBazaar</span>
        </a>
      </header>
      <nav class="admin-nav">
        <a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">Nadzorna ploča</a>
        <a href="products.php" class="<?= in_array($current_page, ['products.php', 'product_new.php', 'product_edit.php']) ? 'active' : '' ?>">Proizvodi</a>
        <a href="orders.php" class="<?= in_array($current_page, ['orders.php', 'order_details.php']) ? 'active' : '' ?>">Narudžbe</a>
        <a href="users.php" class="<?= in_array($current_page, ['users.php', 'user_edit.php']) ? 'active' : '' ?>">Korisnici</a>
        <a href="reviews.php" class="<?= $current_page === 'reviews.php' ? 'active' : '' ?>">Recenzije</a>
        <a href="coupons.php" class="<?= in_array($current_page, ['coupons.php', 'coupon_new.php']) ? 'active' : '' ?>">Kuponi</a>
      </nav>
      <footer class="sidebar-footer">
        <a href="../actions/logout.php">Odjava</a>
      </footer>
    </aside>
    <main class="admin-content">