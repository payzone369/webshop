<?php
  $title = 'Games — ByteBazaar';
  $page  = 'games';
  $extra_css = ['/project/public/assets/css/consoles.css'];
  // IMPORTANT: Load the new shop filter script
  $extra_js = ['/project/public/assets/js/shop-filters.js'];
  include __DIR__ . '/partials/header.php';

  // Taxonomies for filters
  $plats  = $mysqli->query("SELECT name, slug FROM platforms ORDER BY name")->fetch_all(MYSQLI_ASSOC);
  $genres = $mysqli->query("SELECT name, slug FROM genres ORDER BY name")->fetch_all(MYSQLI_ASSOC);

  // Read GET params for initial page load
  $q    = trim($_GET['q'] ?? '');
  $sort = $_GET['sort'] ?? 'featured';
  $activePlatforms = isset($_GET['platforms']) && is_array($_GET['platforms']) ? $_GET['platforms'] : [];
  $activeGenres    = isset($_GET['genres']) && is_array($_GET['genres']) ? $_GET['genres'] : [];

  // Build SQL for the initial page load
  $where  = ['cat.slug = ?'];
  $params = ['games'];
  $types  = 's';

  if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.subtitle LIKE ?)';
    $like = "%$q%";
    $params[] = $like; $params[] = $like;
    $types   .= 'ss';
  }

  if ($activePlatforms) {
    $in = implode(',', array_fill(0, count($activePlatforms), '?'));
    $where[] = "p.id IN (
      SELECT product_id FROM product_platform
      WHERE platform_id IN (SELECT id FROM platforms WHERE slug IN ($in))
    )";
    foreach ($activePlatforms as $slug) { $params[] = $slug; $types .= 's'; }
  }

  if ($activeGenres) {
    $in = implode(',', array_fill(0, count($activeGenres), '?'));
    $where[] = "p.id IN (
      SELECT product_id FROM product_genre
      WHERE genre_id IN (SELECT id FROM genres WHERE slug IN ($in))
    )";
    foreach ($activeGenres as $slug) { $params[] = $slug; $types .= 's'; }
  }

  $order = match ($sort) {
    'price-asc'  => 'p.price ASC',
    'price-desc' => 'p.price DESC',
    'newest'     => 'p.release_date DESC',
    'name-asc'   => 'p.name ASC',
    default      => 'p.popularity DESC',
  };

  $sql = "SELECT p.id, p.name, p.subtitle, p.price, p.image_url, p.compare_at_price
          FROM products p
          JOIN categories cat ON p.category_id = cat.id
          WHERE " . implode(' AND ', $where) . "
          ORDER BY $order
          LIMIT 200";

    $stmt = $mysqli->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
        error_log($mysqli->error);
        $products = [];
    }
?>

<section class="section shop-header">
  <div class="container">
    <div class="shop-toolbar">
      <div class="toolbar-left">
        <h1>Games</h1>
        <button class="btn btn-sm toggle-filters" data-toggle="filters" aria-expanded="false" aria-controls="filters">Filters</button>
        <div class="result-count" aria-live="polite"><span id="result-count"><?= count($products) ?></span> products</div>
      </div>
      <div class="toolbar-right">
        <!-- This form is now controlled by JavaScript -->
        <form class="toolbar-right" style="display:flex; gap:.5rem;">
          <label class="sr-only" for="q">Search</label>
          <input id="q" class="search" type="search" name="q" value="<?= e($q) ?>" placeholder="Search games…">
          <label class="sr-only" for="sort">Sort</label>
          <select id="sort" class="sort" name="sort">
            <?php $opts = ['featured'=>'Featured','price-asc'=>'Price: Low to High','price-desc'=>'Price: High to Low','newest'=>'Newest','name-asc'=>'Name A–Z'];
              foreach($opts as $k=>$v): ?>
              <option value="<?= e($k) ?>" <?= $sort===$k?'selected':'' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
    </div>
  </div>
</section>

<main id="main" class="section">
  <!-- Added data-page attribute for our JavaScript to identify the category -->
  <div class="container shop-layout" data-page="games">
    <aside id="filters" class="filters" aria-label="Filters">
      <!-- This form is now controlled by JavaScript -->
      <form>
        <div class="filter-group">
          <div class="filter-head"><h2>Platform</h2></div>
          <ul class="checklist">
            <?php foreach ($plats as $pl): $checked = in_array($pl['slug'], $activePlatforms, true); ?>
              <li><label class="check"><input type="checkbox" name="platforms[]" value="<?= e($pl['slug']) ?>" <?= $checked?'checked':'' ?>> <span><?= e($pl['name']) ?></span></label></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="filter-group">
          <div class="filter-head"><h2>Genre</h2></div>
          <ul class="checklist">
            <?php foreach ($genres as $gn): $checked = in_array($gn['slug'], $activeGenres, true); ?>
              <li><label class="check"><input type="checkbox" name="genres[]" value="<?= e($gn['slug']) ?>" <?= $checked?'checked':'' ?>> <span><?= e($gn['name']) ?></span></label></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="filter-actions">
          <button type="button" class="btn btn-sm btn-ghost" data-action="reset-filters">Reset Filters</button>
        </div>
      </form>
    </aside>

    <section class="results">
      <!-- The content of this grid will be dynamically replaced by JavaScript -->
      <div class="product-grid" id="grid">
        <?php if (!$products): ?>
          <div id="empty" class="empty"><p>No games found matching your criteria.</p></div>
        <?php else: foreach ($products as $p): ?>
            <?php bb_render_card($p); // Using the shared rendering function ?>
        <?php endforeach; endif; ?>
      </div>
    </section>
  </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
