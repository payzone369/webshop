<?php require_once __DIR__ . '/../includes/init.php'; ?>

<?php
  // Page vars (override per page)
  $title = $title ?? 'ByteBazaar — Games & Consoles';
  $description = $description ?? 'Modern e-commerce for games and consoles. Hot deals, best sellers, and new arrivals.';
  $page  = $page  ?? basename($_SERVER['SCRIPT_NAME'], '.php');

  // Calculate the initial cart count directly from the session
  $initial_cart_count = 0;
  if (!empty($_SESSION['cart'])) {
    $initial_cart_count = array_sum(array_column($_SESSION['cart'], 'qty'));
  }
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= htmlspecialchars($title, ENT_QUOTES) ?></title>
    <meta name="description" content="<?= htmlspecialchars($description, ENT_QUOTES) ?>" />
    <link rel="stylesheet" href="/project/public/assets/css/styles.css">
    <?php if (!empty($extra_css)) foreach ($extra_css as $css): ?>
      <link rel="stylesheet" href="<?= htmlspecialchars($css, ENT_QUOTES) ?>" />
    <?php endforeach; ?>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
     <?php // -- ADD THIS BLOCK --
      if (!empty($_SESSION['is_logged_in']) && !empty($_SESSION['user_id'])): 
    ?>
      <meta name="user-id" content="<?= (int)$_SESSION['user_id'] ?>">
    <?php 
      endif; 
    ?>
  </head>

  <body>
    <a class="skip-link" href="#main">Skip to content</a>

    <header class="site-header">
      <div class="container header-inner">
        <div class="brand">
          <a class="logo" href="index.php" aria-label="ByteBazaar home">
            <svg aria-hidden="true" viewBox="0 0 32 32" class="logo-mark"><rect x="0" y="0" width="32" height="32" rx="8"></rect><path d="M9 15h14v2H9zM12 10h8v2h-8zM12 20h8v2h-8z" class="logo-glyph"></path></svg>
            <span class="logo-type">ByteBazaar</span>
          </a>
        </div>

        <button class="nav-toggle" aria-controls="primary-nav" aria-expanded="false" aria-label="Toggle menu">
          <span class="bar"></span><span class="bar"></span><span class="bar"></span>
        </button>

        <nav id="primary-nav" class="nav" aria-label="Primary">
          <ul class="nav-list">
            <li><a href="index.php"    <?= $page==='index'    ? 'aria-current="page"' : '' ?>>Home</a></li>
            <li><a href="consoles.php" <?= $page==='consoles' ? 'aria-current="page"' : '' ?>>Consoles</a></li>
            <li><a href="games.php"    <?= $page==='games'    ? 'aria-current="page"' : '' ?>>Games</a></li>
            <li>
              <a href="cart.php" class="nav-cart" aria-label="Cart">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6h.94c.45 0 .84.3.96.73l.3 1.12M8 9h9.4a1 1 0 0 1 .98 1.2l-1 5a1 1 0 0 1-.98.8H9.6a1 1 0 0 1-.98-.8L7.4 8M6 6H4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.5" fill="currentColor"/><circle cx="17" cy="20" r="1.5" fill="currentColor"/></svg>
                <span class="label">Cart</span>
                <!-- UPDATED: This span will only be rendered if the cart is not empty -->
                <?php if ($initial_cart_count > 0): ?>
                    <span class="count" id="cart-count"><?= $initial_cart_count ?></span>
                <?php else: ?>
                    <span class="count" id="cart-count" style="display: none;">0</span>
                <?php endif; ?>
              </a>
            </li>
            <li class="divider"></li>
            <div id="nav-auth-section" style="display: contents;">
                <?php if (!empty($_SESSION['is_logged_in'])): ?>
                    <li><a href="profile.php" <?= $page==='profile' ? 'aria-current="page"' : '' ?>>Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php"   <?= $page==='login'    ? 'aria-current="page"' : '' ?>>Login</a></li>
                    <li><a class="btn btn-sm" href="register.php" <?= $page==='register' ? 'aria-current="page"' : '' ?>>Register</a></li>
                <?php endif; ?>
            </div>
          </ul>
        </nav>
      </div>
    </header>
