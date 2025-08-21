<?php
  define('IS_ADMIN_PAGE', true);
  require __DIR__ . '/_auth.php';

  // Dohvati ID narudžbe iz URL-a
  $order_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
  if (!$order_id) {
    header('Location: orders.php?err=invalid_id');
    exit;
  }

  // Dohvati osnovne podatke o narudžbi
  $order_stmt = $mysqli->prepare("SELECT * FROM orders WHERE id = ?");
  $order_stmt->bind_param('i', $order_id);
  $order_stmt->execute();
  $order = $order_stmt->get_result()->fetch_assoc();
  $order_stmt->close();

  if (!$order) {
    header('Location: orders.php?err=not_found');
    exit;
  }

  // Dohvati sve stavke (proizvode) unutar ove narudžbe
  $items_stmt = $mysqli->prepare("SELECT * FROM order_items WHERE order_id = ?");
  $items_stmt->bind_param('i', $order_id);
  $items_stmt->execute();
  $order_items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $items_stmt->close();
  
  // Mogući statusi narudžbe (za padajući izbornik)
  $statuses = ['pending', 'paid', 'shipped', 'cancelled'];

  $title = 'Admin · Detalji narudžbe #' . $order_id;
  require __DIR__ . '/partials/header.php';
?>

<header class="admin-header">
  <div>
    <h1>Narudžba #<?= e($order['id']) ?></h1>
    <p class="muted">Zaprimljena: <?= date('d.m.Y. H:i', strtotime($order['created_at'])) ?></p>
  </div>
  <a class="btn btn-ghost" href="orders.php">← Sve narudžbe</a>
</header>

<div class="details-grid">
  <div class="admin-card">
    <h3 class="card-header">Detalji</h3>
    <div class="details-list">
      <div><span>Status:</span> <span class="status-pill status-<?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span></div>
      <div><span>Ime i prezime:</span> <strong><?= e($order['full_name']) ?></strong></div>
      <div><span>Adresa:</span> <strong><?= e($order['address']) ?></strong></div>
      <div><span>Grad:</span> <strong><?= e($order['city']) ?></strong></div>
      <div><span>Poštanski broj:</span> <strong><?= e($order['zip']) ?></strong></div>
      <div><span>Ukupan iznos:</span> <strong>€<?= number_format($order['total'], 2) ?></strong></div>
    </div>
    
    <hr>
    
    <h4 class="card-subheader">Promijeni status</h4>
    <form action="../actions/order_update_status.php" method="POST">
      <?= csrf_input() ?>
      <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
      <div class="status-update-form">
        <select name="status" class="form-control">
          <?php foreach ($statuses as $status): ?>
            <option value="<?= e($status) ?>" <?= $status === $order['status'] ? 'selected' : '' ?>>
              <?= e(ucfirst($status)) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Spremi</button>
      </div>
    </form>
  </div>

  <div class="admin-card">
    <h3 class="card-header">Stavke narudžbe (<?= count($order_items) ?>)</h3>
    <div class="table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Proizvod</th>
            <th class="num">Količina</th>
            <th class="num">Cijena/kom</th>
            <th class="num">Ukupno</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($order_items as $item): ?>
            <tr>
              <td><?= e($item['name']) ?></td>
              <td class="num"><?= e($item['qty']) ?></td>
              <td class="num">€<?= number_format($item['price'], 2) ?></td>
              <td class="num">€<?= number_format($item['price'] * $item['qty'], 2) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>