<?php
  define('IS_ADMIN_PAGE', true);
  require __DIR__ . '/_auth.php';

  $coupons = $mysqli->query("SELECT * FROM coupons ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);

  $title = 'Admin · Kuponi';
  require __DIR__ . '/partials/header.php';
?>

<header class="admin-header">
  <div>
    <h1>Kuponi za popust</h1>
    <p class="muted">Kreirajte i upravljajte kuponima.</p>
  </div>
  <a class="btn" href="coupon_new.php">+ Dodaj kupon</a>
</header>

<div class="admin-card">
  <div class="table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Kod</th>
          <th>Tip</th>
          <th class="num">Vrijednost</th>
          <th>Iskorišteno</th>
          <th>Ističe</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($coupons)): ?>
          <tr><td colspan="6" class="muted" style="text-align: center;">Nema kreiranih kupona.</td></tr>
        <?php else: foreach ($coupons as $c): ?>
          <tr>
            <td><strong><?= e($c['code']) ?></strong></td>
            <td><?= e(ucfirst($c['discount_type'])) ?></td>
            <td class="num"><?= $c['discount_type'] === 'percentage' ? e($c['value']) . '%' : '€' . number_format($c['value'], 2) ?></td>
            <td><?= e($c['uses']) ?> / <?= e($c['max_uses']) ?></td>
            <td><?= $c['expires_at'] ? date('d.m.Y.', strtotime($c['expires_at'])) : '—' ?></td>
            <td>
                <?php if ($c['is_active']): ?>
                    <span class="status-pill status-paid">Aktivan</span>
                <?php else: ?>
                    <span class="status-pill status-cancelled">Neaktivan</span>
                <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>