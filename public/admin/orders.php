<?php
  define('IS_ADMIN_PAGE', true);
  require __DIR__ . '/_auth.php';

  // --- PAGINACIJA: Postavke ---
  $per_page = 15;
  $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
  $offset = ($page - 1) * $per_page;

  // --- FILTRIRANJE: Postavke ---
  $filter_status = $_GET['status'] ?? '';
  $allowed_statuses = ['pending', 'paid', 'shipped', 'cancelled'];
  $where_clauses = [];
  $params = [];
  $types = '';

  if (in_array($filter_status, $allowed_statuses)) {
      $where_clauses[] = 'status = ?';
      $params[] = $filter_status;
      $types .= 's';
  }
  
  // --- ISPRAVAK: Definiramo $err varijablu ---
  // Ova varijabla će se koristiti samo za prikaz greške, ali se neće prenositi u linkovima.
  $err = $_GET['err'] ?? '';

  // --- Dohvaćanje ukupnog broja narudžbi za paginaciju ---
  $count_sql = "SELECT COUNT(*) FROM orders";
  if (!empty($where_clauses)) {
      $count_sql .= " WHERE " . implode(' AND ', $where_clauses);
  }
  $count_stmt = $mysqli->prepare($count_sql);
  if (!empty($params)) {
      $count_stmt->bind_param($types, ...$params);
  }
  $count_stmt->execute();
  $total_rows = $count_stmt->get_result()->fetch_row()[0];
  $total_pages = ceil($total_rows / $per_page);

  // --- Glavni upit za dohvaćanje narudžbi ---
  $sql = "SELECT id, user_id, full_name, total, status, created_at FROM orders";
  if (!empty($where_clauses)) {
      $sql .= " WHERE " . implode(' AND ', $where_clauses);
  }
  $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
  
  $stmt = $mysqli->prepare($sql);
  // Dodajemo tipove i parametre za LIMIT i OFFSET
  $final_params = $params;
  $final_params[] = $per_page;
  $final_params[] = $offset;
  $final_types = $types . 'ii';
  
  $stmt->bind_param($final_types, ...$final_params);
  $stmt->execute();
  $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  
  $title = 'Admin · Narudžbe';
  require __DIR__ . '/partials/header.php';
?>

<header class="admin-header">
  <div>
    <h1>Narudžbe</h1>
    <p class="muted">Pregled svih zaprimljenih narudžbi.</p>
  </div>
</header>

<?php if ($err): ?><div class="notice error"><?= e($err) ?></div><?php endif; ?>

<div class="admin-card filters-card">
  <form method="GET" action="orders.php" class="filter-form">
    <div class="field">
      <label for="status">Filtriraj po statusu</label>
      <select name="status" id="status" onchange="this.form.submit()">
        <option value="">Svi statusi</option>
        <?php foreach ($allowed_statuses as $status): ?>
          <option value="<?= e($status) ?>" <?= ($filter_status === $status) ? 'selected' : '' ?>>
            <?= e(ucfirst($status)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <a href="orders.php" class="btn btn-sm btn-ghost">Resetiraj</a>
  </form>
</div>

<div class="admin-card">
  <div class="table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>ID Narudžbe</th>
          <th>Kupac</th>
          <th>Status</th>
          <th class="num">Iznos</th>
          <th>Datum i vrijeme</th>
          <th class="actions">Akcije</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($orders)): ?>
          <tr><td colspan="6" class="muted" style="text-align: center;">Nema narudžbi koje odgovaraju filteru.</td></tr>
        <?php else: foreach ($orders as $order): ?>
          <tr>
            <td>#<?= e($order['id']) ?></td>
            <td><?= e($order['full_name']) ?></td>
            <td>
              <span class="status-pill status-<?= e($order['status']) ?>">
                <?= e(ucfirst($order['status'])) ?>
              </span>
            </td>
            <td class="num">€<?= number_format($order['total'], 2) ?></td>
            <td><?= date('d.m.Y. H:i', strtotime($order['created_at'])) ?></td>
            <td class="actions">
              <a class="btn btn-sm btn-ghost" href="order_details.php?id=<?= (int)$order['id'] ?>">Detalji</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<nav class="pagination" aria-label="Navigacija stranicama">
  <?php if ($total_pages > 1): ?>
    <ul>
      <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <li>
          <a href="?page=<?= $i ?>&status=<?= e($filter_status) ?>" class="<?= ($i == $page) ? 'active' : '' ?>">
            <?= $i ?>
          </a>
        </li>
      <?php endfor; ?>
    </ul>
  <?php endif; ?>
</nav>

<?php require __DIR__ . '/partials/footer.php'; ?>