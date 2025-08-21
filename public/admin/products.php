<?php
  define('IS_ADMIN_PAGE', true);
  require __DIR__ . '/_auth.php';

  // --- PAGINACIJA ---
  $per_page = 15;
  $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
  $offset = ($page - 1) * $per_page;

  // --- FILTRIRANJE ---
  $filter_category = $_GET['category'] ?? '';
  $filter_search = trim($_GET['search'] ?? '');
  $where_clauses = [];
  $params = [];
  $types = '';

  if ($filter_category) {
      $where_clauses[] = 'c.slug = ?';
      $params[] = $filter_category;
      $types .= 's';
  }
  if ($filter_search) {
      $where_clauses[] = 'p.name LIKE ?';
      $params[] = '%' . $filter_search . '%';
      $types .= 's';
  }

  $where_sql = !empty($where_clauses) ? ' WHERE ' . implode(' AND ', $where_clauses) : '';

  // --- Dohvaćanje ukupnog broja proizvoda za paginaciju ---
  $count_sql = "SELECT COUNT(p.id) FROM products p JOIN categories c ON c.id = p.category_id" . $where_sql;
  $count_stmt = $mysqli->prepare($count_sql);
  if (!empty($params)) {
      $count_stmt->bind_param($types, ...$params);
  }
  $count_stmt->execute();
  $total_rows = $count_stmt->get_result()->fetch_row()[0];
  $total_pages = ceil($total_rows / $per_page);
  $count_stmt->close();

  // --- Glavni upit za dohvaćanje proizvoda ---
  $sql = "SELECT p.id, p.name, p.subtitle, p.price, c.name AS category_name
          FROM products p
          JOIN categories c ON c.id = p.category_id
          $where_sql
          ORDER BY p.id DESC
          LIMIT ? OFFSET ?";
          
  $final_params = $params;
  $final_params[] = $per_page;
  $final_params[] = $offset;
  $final_types = $types . 'ii';
  
  $stmt = $mysqli->prepare($sql);
  $stmt->bind_param($final_types, ...$final_params);
  $stmt->execute();
  $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  // Dohvati sve kategorije za filter dropdown
  $categories = $mysqli->query("SELECT name, slug FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);
  
  $title = 'Admin · Proizvodi';
  require __DIR__ . '/partials/header.php';
?>

<header class="admin-header">
  <div>
    <h1>Proizvodi</h1>
    <p class="muted">Dodajte, uredite ili obrišite proizvode iz Vašeg kataloga.</p>
  </div>
  <a class="btn" href="product_new.php">+ Dodaj proizvod</a>
</header>

<div class="admin-card filters-card">
  <form method="GET" action="products.php" class="filter-form">
    <div class="field">
      <label for="search">Pretraga po imenu</label>
      <input type="search" name="search" id="search" value="<?= e($filter_search) ?>" placeholder="Ime proizvoda...">
    </div>
    <div class="field">
      <label for="category">Filtriraj po kategoriji</label>
      <select name="category" id="category">
        <option value="">Sve kategorije</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= e($cat['slug']) ?>" <?= ($filter_category === $cat['slug']) ? 'selected' : '' ?>>
            <?= e($cat['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-sm">Filtriraj</button>
    <a href="products.php" class="btn btn-sm btn-ghost">Resetiraj</a>
  </form>
</div>

<?php if (isset($_GET['created'])): ?><div class="notice success">Proizvod je uspješno kreiran.</div><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><div class="notice success">Proizvod je uspješno ažuriran.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="notice success">Proizvod je uspješno obrisan.</div><?php endif; ?>
<?php if (isset($_GET['err'])): ?><div class="notice error"><?= e($_GET['err']) ?></div><?php endif; ?>

<div class="admin-card">
  <div class="table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Ime</th>
          <th>Kategorija</th>
          <th class="num">Cijena</th>
          <th class="actions">Akcije</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($products)): ?>
          <tr><td colspan="5" class="muted" style="text-align: center;">Nema proizvoda koji odgovaraju filteru.</td></tr>
        <?php else: foreach ($products as $p): ?>
          <tr>
            <td>#<?= (int)$p['id'] ?></td>
            <td>
              <div class="title-cell">
                <strong><?= e($p['name']) ?></strong>
                <?php if (!empty($p['subtitle'])): ?>
                  <div class="muted tiny"><?= e($p['subtitle']) ?></div>
                <?php endif; ?>
              </div>
            </td>
            <td><?= e($p['category_name']) ?></td>
            <td class="num">€<?= number_format((float)$p['price'], 2) ?></td>
            <td class="actions">
              <a class="btn btn-sm btn-ghost" href="product_edit.php?id=<?= (int)$p['id'] ?>">Uredi</a>
              <form method="post" action="../actions/product_delete.php" onsubmit="return confirm('Jeste li sigurni?');" style="display:inline;">
                <?= csrf_input() ?>
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">Obriši</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<nav class="pagination">
  <?php if ($total_pages > 1): ?>
    <ul>
      <?php
        // Pripremamo query string da sačuvamo filtere
        $query_params = ['category' => $filter_category, 'search' => $filter_search];
        $query_string = http_build_query(array_filter($query_params));
      ?>
      <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <li>
          <a href="?page=<?= $i ?>&<?= $query_string ?>" class="<?= ($i == $page) ? 'active' : '' ?>">
            <?= $i ?>
          </a>
        </li>
      <?php endfor; ?>
    </ul>
  <?php endif; ?>
</nav>

<?php require __DIR__ . '/partials/footer.php'; ?>