<?php
  define('IS_ADMIN_PAGE', true);
  require __DIR__ . '/_auth.php';

  // Dohvati ID korisnika iz URL-a
  $user_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
  if (!$user_id) {
    header('Location: users.php?err=invalid_id');
    exit;
  }

  // Dohvati podatke o korisniku iz baze
  $stmt = $mysqli->prepare("SELECT id, first_name, last_name, email, role FROM users WHERE id = ?");
  $stmt->bind_param('i', $user_id);
  $stmt->execute();
  $user = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  if (!$user) {
    header('Location: users.php?err=not_found');
    exit;
  }
  
  // Moguće uloge (za padajući izbornik)
  $roles = ['user', 'admin'];

  $title = 'Admin · Uredi korisnika #' . $user_id;
  require __DIR__ . '/partials/header.php';
?>

<header class="admin-header">
  <div>
    <h1>Uredi korisnika: <?= e($user['first_name']) ?> <?= e($user['last_name']) ?></h1>
    <p class="muted">Korisnik #<?= e($user['id']) ?></p>
  </div>
  <a class="btn btn-ghost" href="users.php">← Svi korisnici</a>
</header>

<?php if (isset($_GET['err'])): ?><div class="notice error"><?= e($_GET['err']) ?></div><?php endif; ?>

<div class="admin-card">
  <form method="POST" action="../actions/user_update.php" class="form-grid">
    <?= csrf_input() ?>
    <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">

    <div class="grid-2">
      <div class="field">
        <label for="first_name">Ime</label>
        <input type="text" name="first_name" id="first_name" value="<?= e($user['first_name']) ?>" required>
      </div>
      <div class="field">
        <label for="last_name">Prezime</label>
        <input type="text" name="last_name" id="last_name" value="<?= e($user['last_name']) ?>" required>
      </div>
    </div>

    <div class="grid-2">
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" value="<?= e($user['email']) ?>" readonly disabled>
        <p class="muted tiny">Email adresa se ne može mijenjati.</p>
      </div>
      <div class="field">
        <label for="role">Uloga</label>
        <select name="role" id="role">
          <?php foreach ($roles as $role): ?>
            <option value="<?= e($role) ?>" <?= ($role === $user['role']) ? 'selected' : '' ?>>
              <?= e(ucfirst($role)) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    
    <div class="form-actions">
      <button type="submit" class="btn">Spremi promjene</button>
      <a class="btn btn-ghost" href="users.php">Odustani</a>
    </div>
  </form>
</div>


<?php require __DIR__ . '/partials/footer.php'; ?>user_update.php