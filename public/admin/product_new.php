<?php
  define('IS_ADMIN_PAGE', true);
  require __DIR__ . '/_auth.php';

  $title = 'Admin · Proizvodi';
  $extra_css = ['../assets/css/admin.css'];
  require __DIR__ . '/partials/header.php';

  // Load taxonomies
  $cats  = $mysqli->query("SELECT id, name, slug FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);
  $plats = $mysqli->query("SELECT id, name, slug FROM platforms ORDER BY name")->fetch_all(MYSQLI_ASSOC);
  $gens  = $mysqli->query("SELECT id, name, slug FROM genres ORDER BY name")->fetch_all(MYSQLI_ASSOC);

  $err = $_GET['err'] ?? '';
?>
<main id="main" class="section">
  <div class="container">
    <header class="admin-header">
      <div>
        <h1>New product</h1>
        <p class="muted">Fill out details below. You can always edit later.</p>
      </div>
      <a class="btn btn-ghost" href="products.php">← Back</a>
    </header>

    <?php if ($err): ?><div class="notice error"><?= e($err) ?></div><?php endif; ?>

    <form method="post" action="../actions/product_create.php" class="admin-card form-grid" novalidate>
      <?= csrf_input() ?>

      <div class="grid-2">
        <div class="field">
          <label for="name">Name</label>
          <input id="name" name="name" required />
        </div>
        <div class="field">
          <label for="category_slug">Category</label>
          <select id="category_slug" name="category_slug" required>
            <?php foreach ($cats as $c): ?>
              <option value="<?= e($c['slug']) ?>"><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid-2">
        <div class="field">
          <label for="subtitle">Subtitle <span class="muted tiny">(optional)</span></label>
          <input id="subtitle" name="subtitle" />
        </div>
        <div class="field">
          <label for="image_url">Image URL</label>
          <input id="image_url" name="image_url" placeholder="https://…" />
        </div>
      </div>

      <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="4"></textarea>
      </div>

      <div class="grid-3">
        <div class="field">
          <label for="price">Price (€)</label>
          <input id="price" name="price" type="number" step="0.01" min="0" required />
        </div>
        <div class="field">
          <label for="compare_at_price">Old price (strike-through) <span class="muted tiny">(optional)</span></label>
          <input id="compare_at_price" name="compare_at_price" type="number" step="0.01" min="0" />
        </div>
        <div class="field">
          <label for="popularity">Popularity</label>
          <input id="popularity" name="popularity" type="number" step="1" min="0" value="0" />
        </div>
      </div>

      <div class="grid-2">
  <div class="field">
    <label for="release_date">Release date</label>
    <input id="release_date" name="release_date" type="date" />
  </div>
  <div class="field">
    <label for="quantity">Quantity in stock</label>
    <input id="quantity" name="quantity" type="number" min="0" value="0" required />
  </div>
</div>

      <div class="grid-2">
        <div class="field">
          <label>Platforms</label>
          <div class="chips">
            <?php foreach ($plats as $pl): ?>
              <label class="check chip"><input type="checkbox" name="platforms[]" value="<?= e($pl['slug']) ?>"> <span><?= e($pl['name']) ?></span></label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="field">
          <label>Genres</label>
          <div class="chips">
            <?php foreach ($gens as $gn): ?>
              <label class="check chip"><input type="checkbox" name="genres[]" value="<?= e($gn['slug']) ?>"> <span><?= e($gn['name']) ?></span></label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <button class="btn" type="submit">Save product</button>
        <a class="btn btn-ghost" href="products.php">Cancel</a>
      </div>
    </form>
  </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
