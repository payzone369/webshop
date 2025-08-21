<?php
  define('IS_ADMIN_PAGE', true);
  require __DIR__ . '/_auth.php';
  
  $title = 'Admin · Novi kupon';
  require __DIR__ . '/partials/header.php';
?>

<header class="admin-header">
  <div>
    <h1>Novi kupon</h1>
    <p class="muted">Ispunite podatke za novi kupon za popust.</p>
  </div>
  <a class="btn btn-ghost" href="coupons.php">← Svi kuponi</a>
</header>

<div class="admin-card">
  <form method="POST" action="../actions/coupon_create.php" class="form-grid">
    <?= csrf_input() ?>
    <div class="grid-2">
      <div class="field">
        <label for="code">Kod kupona</label>
        <input type="text" name="code" id="code" required>
        <p class="muted tiny">Npr. LJETO20, CRNIPETAK. Korisnici će upisivati ovaj kod.</p>
      </div>
      <div class="field">
        <label for="discount_type">Tip popusta</label>
        <select name="discount_type" id="discount_type">
            <option value="percentage">Postotak (%)</option>
            <option value="fixed">Fiksni iznos (€)</option>
        </select>
      </div>
    </div>
    <div class="grid-2">
        <div class="field">
            <label for="value">Vrijednost</label>
            <input type="number" step="0.01" min="0" name="value" id="value" required>
            <p class="muted tiny">Unesite samo broj, npr. 15 za 15% ili 10 za 10€.</p>
        </div>
        <div class="field">
            <label for="expires_at">Datum isteka (opcionalno)</label>
            <input type="date" name="expires_at" id="expires_at">
        </div>
    </div>
    <div class="grid-2">
        <div class="field">
            <label for="max_uses">Maksimalan broj korištenja</label>
            <input type="number" min="1" name="max_uses" id="max_uses" value="1" required>
        </div>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn">Spremi kupon</button>
      <a href="coupons.php" class="btn btn-ghost">Odustani</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>