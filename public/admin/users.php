<?php
  // Definiramo konstantu i uključujemo sigurnosnu provjeru
  define('IS_ADMIN_PAGE', true);
  require __DIR__ . '/_auth.php';

  // --- PAGINACIJA ---
  $per_page = 15;
  $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
  $offset = ($page - 1) * $per_page;

  // --- FILTRIRANJE ---
  $filter_role = $_GET['role'] ?? '';
  $filter_search = trim($_GET['search'] ?? '');
  $allowed_roles = ['admin', 'user'];
  $where_clauses = [];
  $params = [];
  $types = '';

  if (in_array($filter_role, $allowed_roles)) {
      $where_clauses[] = 'role = ?';
      $params[] = $filter_role;
      $types .= 's';
  }
  if ($filter_search) {
      // Pretražujemo po imenu, prezimenu i emailu
      $where_clauses[] = '(first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)';
      $search_term = '%' . $filter_search . '%';
      $params[] = $search_term;
      $params[] = $search_term;
      $params[] = $search_term;
      $types .= 'sss';
  }

  $where_sql = !empty($where_clauses) ? ' WHERE ' . implode(' AND ', $where_clauses) : '';

  // --- Dohvaćanje ukupnog broja korisnika za paginaciju ---
  $count_sql = "SELECT COUNT(*) FROM users" . $where_sql;
  $count_stmt = $mysqli->prepare($count_sql);
  if (!empty($params)) {
      $count_stmt->bind_param($types, ...$params);
  }
  $count_stmt->execute();
  $total_rows = $count_stmt->get_result()->fetch_row()[0];
  $total_pages = ceil($total_rows / $per_page);
  $count_stmt->close();

  // --- Glavni upit za dohvaćanje korisnika ---
  $sql = "SELECT id, first_name, last_name, email, role, created_at 
          FROM users
          $where_sql
          ORDER BY created_at DESC
          LIMIT ? OFFSET ?";
          
  $final_params = $params;
  $final_params[] = $per_page;
  $final_params[] = $offset;
  $final_types = $types . 'ii';
  
  $stmt = $mysqli->prepare($sql);
  $stmt->bind_param($final_types, ...$final_params);
  $stmt->execute();
  $users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();
  
  $title = 'Admin · Korisnici';
  require __DIR__ . '/partials/header.php';
?>

<header class="admin-header">
  <div>
    <h1>Korisnici</h1>
    <p class="muted">Pregled svih registriranih korisnika.</p>
  </div>
</header>

<div class="admin-card filters-card">
  <form method="GET" action="users.php" class="filter-form">
    <div class="field">
      <label for="search">Pretraga</label>
      <input type="search" name="search" id="search" value="<?= e($filter_search) ?>" placeholder="Ime, prezime, email...">
    </div>
    <div class="field">
      <label for="role">Filtriraj po ulozi</label>
      <select name="role" id="role">
        <option value="">Sve uloge</option>
        <?php foreach ($allowed_roles as $role): ?>
          <option value="<?= e($role) ?>" <?= ($filter_role === $role) ? 'selected' : '' ?>>
            <?= e(ucfirst($role)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-sm">Filtriraj</button>
    <a href="users.php" class="btn btn-sm btn-ghost">Resetiraj</a>
  </form>
</div>

<div class="admin-card">
  <div class="table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Ime i prezime</th>
          <th>Email</th>
          <th>Uloga</th>
          <th>Datum registracije</th>
          <th class="actions">Akcije</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($users)): ?>
          <tr><td colspan="6" class="muted" style="text-align: center;">Nema korisnika koji odgovaraju filteru.</td></tr>
        <?php else: foreach ($users as $user): ?>
          <tr>
            <td>#<?= e($user['id']) ?></td>
            <td><?= e($user['first_name']) ?> <?= e($user['last_name']) ?></td>
            <td><?= e($user['email']) ?></td>
            <td>
              <span class="status-pill status-<?= e($user['role']) ?>">
                <?= e(ucfirst($user['role'])) ?>
              </span>
            </td>
            <td><?= date('d.m.Y.', strtotime($user['created_at'])) ?></td>
            <td class="actions">
              <a class="btn btn-sm btn-ghost" href="user_edit.php?id=<?= (int)$user['id'] ?>">Uredi</a>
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
        $query_params = ['role' => $filter_role, 'search' => $filter_search];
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

<?php
  // Uključujemo admin footer
  require __DIR__ . '/partials/footer.php';
?>