<?php
  // Definiramo konstantu da header zna da je sigurno učitati stranicu
  define('IS_ADMIN_PAGE', true);
  // Uključujemo sigurnosnu provjeru
  require __DIR__ . '/_auth.php';

  // --- DOHVAĆANJE NOVIH STATISTIKA ---

  // 1. Statistika za današnji dan
  $today = date('Y-m-d');
  $stats_today_stmt = $mysqli->prepare(
      "SELECT 
          COALESCE(SUM(total), 0) AS revenue_today, 
          COALESCE(COUNT(*), 0) AS orders_today 
       FROM orders 
       WHERE DATE(created_at) = ?"
  );
  $stats_today_stmt->bind_param('s', $today);
  $stats_today_stmt->execute();
  $stats_today = $stats_today_stmt->get_result()->fetch_assoc();

  // 2. Ukupni prihodi
  $total_revenue = $mysqli->query("SELECT COALESCE(SUM(total), 0) FROM orders")->fetch_row()[0];

  // 3. Novi korisnici danas
  $new_users_today = $mysqli->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()")->fetch_row()[0];

  // 4. Dohvaćanje posljednjih 5 narudžbi
  $recent_orders_stmt = $mysqli->prepare(
      "SELECT id, full_name, total, status, created_at 
       FROM orders 
       ORDER BY created_at DESC 
       LIMIT 5"
  );
  $recent_orders_stmt->execute();
  $recent_orders = $recent_orders_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ... nakon dohvaćanja recent_orders ...
// 5. Dohvaćanje proizvoda s niskim zalihama (manje od 5)
$low_stock_stmt = $mysqli->prepare("SELECT id, name, quantity FROM products WHERE quantity < 5 AND quantity > 0 ORDER BY quantity ASC LIMIT 5");
$low_stock_stmt->execute();
$low_stock_products = $low_stock_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ... nakon dohvaćanja low_stock_products ...

// 6. Dohvaćanje rasprodanih proizvoda (količina je 0)
$out_of_stock_stmt = $mysqli->prepare("SELECT id, name FROM products WHERE quantity <= 0 ORDER BY name ASC LIMIT 5");
$out_of_stock_stmt->execute();
$out_of_stock_products = $out_of_stock_stmt->get_result()->fetch_all(MYSQLI_ASSOC);


  // Postavljamo naslov stranice i uključujemo header
  $title = 'Admin · Dashboard';
  require __DIR__ . '/partials/header.php';
?>

<header class="admin-header">
  <div>
    <h1>Nadzorna ploča</h1>
    <p class="muted">Pregled aktivnosti za <?= date('d.m.Y.') ?></p>
  </div>
</header>

<header class="admin-header" style="margin-top: 1.5rem;">
  <div>
    <h3>Današnja aktivnost</h3>
  </div>
</header>
<div class="stats-grid">
  <a href="orders.php?filter=today" class="stat-card">
    <div class="stat-icon revenue">€</div>
    <div class="stat-info">
      <h4>Prihodi (danas)</h4>
      <p>€<?= number_format($stats_today['revenue_today'], 2) ?></p>
    </div>
  </a>
  <a href="orders.php?filter=today" class="stat-card">
    <div class="stat-icon orders">🛒</div>
    <div class="stat-info">
      <h4>Narudžbe (danas)</h4>
      <p><?= $stats_today['orders_today'] ?></p>
    </div>
  </a>
  <a href="users.php?filter=today" class="stat-card">
    <div class="stat-icon users">👤</div>
    <div class="stat-info">
      <h4>Novi korisnici (danas)</h4>
      <p><?= $new_users_today ?></p>
    </div>
  </a>
</div>

<header class="admin-header" style="margin-top: 2rem;">
  <div>
    <h3>Ukupno stanje</h3>
  </div>
</header>
<div class="stats-grid">
  <a href="orders.php" class="stat-card">
    <div class="stat-icon total-revenue">💰</div>
    <div class="stat-info">
      <h4>Ukupni prihodi</h4>
      <p>€<?= number_format($total_revenue, 2) ?></p>
    </div>
  </a>
  <a href="orders.php" class="stat-card">
    <div class="stat-icon total-orders">📦</div>
    <div class="stat-info">
      <h4>Ukupno narudžbi</h4>
      <p><?= $mysqli->query("SELECT COUNT(*) FROM orders")->fetch_row()[0] ?? 0 ?></p>
    </div>
  </a>
  <a href="users.php" class="stat-card">
    <div class="stat-icon total-users">👥</div>
    <div class="stat-info">
      <h4>Ukupno korisnika</h4>
      <p><?= $mysqli->query("SELECT COUNT(*) FROM users")->fetch_row()[0] ?></p>
    </div>
  </a>
</div>



<div class="activity-grid">
    <div class="admin-card recent-activity">
        <h3 class="card-header">Upozorenja o niskim zalihama</h3>
        <?php if (empty($low_stock_products)): ?>
            <p class="muted" style="padding: 1rem 1.25rem;">Nema proizvoda s niskim zalihama.</p>
        <?php else: ?>
            <ul class="activity-list">
                <?php foreach ($low_stock_products as $p): ?>
                    <li>
                        <span>Ostalo još samo <strong><?= e($p['quantity']) ?> kom</strong></span>
                        <a href="product_edit.php?id=<?= e($p['id']) ?>"><?= e($p['name']) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="admin-card recent-activity">
        <h3 class="card-header">Rasprodani proizvodi</h3>
        <?php if (empty($out_of_stock_products)): ?>
            <p class="muted" style="padding: 1rem 1.25rem;">Nema rasprodanih proizvoda.</p>
        <?php else: ?>
            <ul class="activity-list">
                <?php foreach ($out_of_stock_products as $p): ?>
                    <li>
                        <span>Količina: <strong>0</strong></span>
                        <a href="product_edit.php?id=<?= e($p['id']) ?>"><?= e($p['name']) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div class="admin-card recent-activity">
  <h3 class="card-header">Posljednje narudžbe</h3>
  <div class="table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>ID Narudžbe</th>
          <th>Kupac</th>
          <th>Status</th>
          <th class="num">Iznos</th>
          <th>Datum</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($recent_orders)): ?>
          <tr><td colspan="5" class="muted">Nema narudžbi za prikaz.</td></tr>
        <?php else: foreach ($recent_orders as $order): ?>
          <tr>
            <td><a href="order_details.php?id=<?= e($order['id']) ?>" class="link-understated">#<?= e($order['id']) ?></a></td>
            <td><?= e($order['full_name']) ?></td>
            <td><span class="status-pill status-<?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span></td>
            <td class="num">€<?= number_format($order['total'], 2) ?></td>
            <td><?= date('d.m.Y H:i', strtotime($order['created_at'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>


<?php
  // Uključujemo novi footer
  require __DIR__ . '/partials/footer.php';
?>