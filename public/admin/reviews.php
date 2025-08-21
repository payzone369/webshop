<?php
  define('IS_ADMIN_PAGE', true);
  require __DIR__ . '/_auth.php';

  // Dohvaćamo sve recenzije, najnovije prvo
  $sql = "SELECT r.id, r.rating, r.title, r.comment, r.status, r.created_at,
                 p.name AS product_name, p.id AS product_id,
                 u.first_name, u.last_name
          FROM product_reviews r
          JOIN products p ON r.product_id = p.id
          JOIN users u ON r.user_id = u.id
          ORDER BY r.created_at DESC";
  $res = $mysqli->query($sql);
  $reviews = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

  $title = 'Admin · Recenzije';
  require __DIR__ . '/partials/header.php';
?>

<header class="admin-header">
  <div>
    <h1>Recenzije</h1>
    <p class="muted">Odobrite ili obrišite recenzije kupaca.</p>
  </div>
</header>

<div class="admin-card">
  <div class="table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Proizvod</th>
          <th>Autor</th>
          <th>Ocjena</th>
          <th>Naslov</th>
          <th>Status</th>
          <th class="actions">Akcije</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($reviews)): ?>
          <tr><td colspan="6" class="muted" style="text-align: center;">Nema recenzija za prikaz.</td></tr>
        <?php else: foreach ($reviews as $review): ?>
          <tr class="review-main-row">
            <td><a href="../product.php?id=<?= (int)$review['product_id'] ?>" target="_blank" title="Pogledaj proizvod"><?= e($review['product_name']) ?></a></td>
            <td><?= e($review['first_name']) ?></td>
            <td><?= str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']) ?></td>
            <td><?= e($review['title']) ?></td>
            <td>
              <span class="status-pill status-<?= e($review['status']) ?>">
                <?= e(ucfirst($review['status'])) ?>
              </span>
            </td>
            <td class="actions">
              <?php if ($review['status'] === 'pending'): ?>
                <form method="post" action="../actions/review_update_status.php" style="display:inline;">
                  <?= csrf_input() ?>
                  <input type="hidden" name="review_id" value="<?= (int)$review['id'] ?>">
                  <input type="hidden" name="status" value="approved">
                  <button class="btn btn-sm" type="submit">Odobri</button>
                </form>
              <?php endif; ?>
              <form method="post" action="../actions/review_delete.php" onsubmit="return confirm('Jeste li sigurni?');" style="display:inline;">
                <?= csrf_input() ?>
                <input type="hidden" name="review_id" value="<?= (int)$review['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">Obriši</button>
              </form>
            </td>
          </tr>
          <?php if (!empty($review['comment'])): ?>
            <tr class="review-comment-row">
              <td colspan="6" class="review-comment-cell">
                <p><?= nl2br(e($review['comment'])) ?></p>
              </td>
            </tr>
          <?php endif; ?>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>