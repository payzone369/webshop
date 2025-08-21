<?php
  define('IS_ADMIN_PAGE', true);
  require __DIR__ . '/_auth.php';

  $title = 'Admin · Proizvodi';
  $extra_css = ['../assets/css/admin.css'];
  require __DIR__ . '/partials/header.php';

  $id = (int)($_GET['id'] ?? 0);
  if ($id <= 0) { header('Location: products.php?err=invalid+id'); exit; }

  // Load product + current category slug
  $stmt = $mysqli->prepare('SELECT p.*, c.slug AS category_slug FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ? LIMIT 1');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $p = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  if (!$p) { header('Location: products.php?err=not+found'); exit; }

  // Taxonomies
  $cats  = $mysqli->query("SELECT id, name, slug FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);
  $plats = $mysqli->query("SELECT id, name, slug FROM platforms ORDER BY name")->fetch_all(MYSQLI_ASSOC);
  $gens  = $mysqli->query("SELECT id, name, slug FROM genres ORDER BY name")->fetch_all(MYSQLI_ASSOC);

  // Current links
  $activePl = [];
  $stmt = $mysqli->prepare('SELECT pl.slug FROM product_platform pp JOIN platforms pl ON pl.id = pp.platform_id WHERE pp.product_id = ?');
  $stmt->bind_param('i', $id); $stmt->execute();
  $r = $stmt->get_result(); while($row = $r->fetch_assoc()) $activePl[] = $row['slug']; $stmt->close();

  $activeGn = [];
  $stmt = $mysqli->prepare('SELECT g.slug FROM product_genre pg JOIN genres g ON g.id = pg.genre_id WHERE pg.product_id = ?');
  $stmt->bind_param('i', $id); $stmt->execute();
  $r = $stmt->get_result(); while($row = $r->fetch_assoc()) $activeGn[] = $row['slug']; $stmt->close();

  $err = $_GET['err'] ?? '';
?>
<main id="main" class="section">
  <div class="container">
    <header class="admin-header">
      <div>
        <h1>Edit: <?= e($p['name']) ?></h1>
        <p class="muted">Product #<?= (int)$p['id'] ?></p>
      </div>
      <a class="btn btn-ghost" href="products.php">← Back</a>
    </header>

    <?php if ($err): ?><div class="notice error"><?= e($err) ?></div><?php endif; ?>

    <form method="post" action="../actions/product_update.php" class="admin-card form-grid" novalidate>
      <?= csrf_input() ?>
      <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">

      <div class="grid-2">
        <div class="field">
          <label for="name">Name</label>
          <input id="name" name="name" required value="<?= e($p['name']) ?>" />
        </div>
        <div class="field">
          <label for="category_slug">Category</label>
          <select id="category_slug" name="category_slug" required>
            <?php foreach ($cats as $c): ?>
              <option value="<?= e($c['slug']) ?>" <?= $p['category_slug']===$c['slug']?'selected':'' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid-2">
        <div class="field">
          <label for="subtitle">Subtitle <span class="muted tiny">(optional)</span></label>
          <input id="subtitle" name="subtitle" value="<?= e($p['subtitle'] ?? '') ?>" />
        </div>
        <div class="field">
          <label for="image_url">Image URL</label>
          <input id="image_url" name="image_url" value="<?= e($p['image_url'] ?? '') ?>" />
        </div>
      </div>

      <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="4"><?= e($p['description'] ?? '') ?></textarea>
      </div>

      <div class="grid-3">
        <div class="field">
          <label for="price">Price (€)</label>
          <input id="price" name="price" type="number" step="0.01" min="0" required value="<?= e(number_format((float)$p['price'],2,'.','')) ?>" />
        </div>
        <div class="field">
          <label for="compare_at_price">Old price (strike-through)</label>
          <input id="compare_at_price" name="compare_at_price" type="number" step="0.01" min="0"
                 value="<?= $p['compare_at_price']===null ? '' : e(number_format((float)$p['compare_at_price'],2,'.','')) ?>" />
        </div>
        <div class="field">
          <label for="popularity">Popularity</label>
          <input id="popularity" name="popularity" type="number" step="1" min="0" value="<?= (int)$p['popularity'] ?>" />
        </div>
      </div>

      <div class="grid-2">
  <div class="field">
    <label for="release_date">Release date</label>
    <input id="release_date" name="release_date" type="date" value="<?= e($p['release_date'] ?? '') ?>" />
  </div>
  <div class="field">
    <label for="quantity">Quantity in stock</label>
    <input id="quantity" name="quantity" type="number" min="0" value="<?= (int)($p['quantity'] ?? 0) ?>" required />
  </div>
</div>

      <div class="grid-2">
        <div class="field">
          <label>Platforms</label>
          <div class="chips">
            <?php foreach ($plats as $pl): ?>
              <label class="check chip">
                <input type="checkbox" name="platforms[]" value="<?= e($pl['slug']) ?>" <?= in_array($pl['slug'],$activePl)?'checked':'' ?>>
                <span><?= e($pl['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="field">
          <label>Genres</label>
          <div class="chips">
            <?php foreach ($gens as $gn): ?>
              <label class="check chip">
                <input type="checkbox" name="genres[]" value="<?= e($gn['slug']) ?>" <?= in_array($gn['slug'],$activeGn)?'checked':'' ?>>
                <span><?= e($gn['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <button class="btn" type="submit">Save changes</button>
        <a class="btn btn-ghost" href="products.php">Cancel</a>
      </div>
    </form>
  </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
