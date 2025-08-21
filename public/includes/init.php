<?php
// Sessions
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// MySQLi (XAMPP defaults: root / no password)
$mysqli = @new mysqli('127.0.0.1', 'root', '', 'bytebazaar', 3306);
if ($mysqli->connect_errno) { http_response_code(500); exit('DB connection failed: '.$mysqli->connect_error); }
$mysqli->set_charset('utf8mb4');

// Helpers
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// CSRF
function csrf_token(): string {
  if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(16));
  return $_SESSION['_csrf'];
}
function csrf_input(): string { return '<input type="hidden" name="_token" value="'.e(csrf_token()).'">'; }
function csrf_verify_header(): bool {
  $hdr = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
  return $hdr !== '' && isset($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $hdr);
}

// --- DODAJTE OVU NOVU FUNKCIJU ---
function csrf_verify(): bool {
  $token = $_POST['_token'] ?? '';
  if ($token === '' || empty($_SESSION['_csrf'])) {
    return false;
  }
  return hash_equals($_SESSION['_csrf'], $token);
}
// --- KRAJ NOVOG KODA ---

// Flash (one-time messages across redirect)
function flash(string $key, ?string $val=null){
  if ($val===null){ $v = $_SESSION['flash'][$key] ?? null; unset($_SESSION['flash'][$key]); return $v; }
  $_SESSION['flash'][$key] = $val;
}

// =============================================================================
// SHARED PRODUCT CARD RENDERER
// =============================================================================
if (!function_exists('bb_render_card')):
function bb_render_card(array $p, ?string $badge = null, ?int $sold = null) {
    $id    = (int)($p['id'] ?? 0);
    $name  = (string)($p['name'] ?? 'Product');
    $img   = (string)($p['image_url'] ?? '');
    $price = (float)($p['price'] ?? 0);
    $sub   = (string)($p['subtitle'] ?? '');

    $cmp = isset($p['compare_at_price']) ? (float)$p['compare_at_price'] : null;
    $hasDisc = $cmp !== null && $cmp > $price + 0.009;
    $pct = $hasDisc ? max(1, (int)round((($cmp - $price) / $cmp) * 100)) : null;
    ?>
    <article class="product-card" data-product-id="<?= $id ?>">
      <a class="product-media" href="product.php?id=<?= $id ?>">
        <div class="card-badges">
          <?php if ($badge): ?><span class="card-badge badge-hot"><?= e($badge) ?></span><?php endif; ?>
          <?php if ($hasDisc): ?><span class="card-badge badge-discount">-<?= (int)$pct ?>%</span><?php endif; ?>
        </div>
        <img alt="<?= e($name) ?>" loading="lazy" src="<?= e($img) ?>">
      </a>
      <div class="product-body">
        <h3 class="product-title"><a href="product.php?id=<?= $id ?>"><?= e($name) ?></a></h3>
        <?php if ($sub): ?><p class="product-sub"><?= e($sub) ?></p><?php endif; ?>
        <div class="price-row">
          <span class="price">€<?= number_format($price, 2) ?></span>
          <?php if ($hasDisc): ?><span class="price-compare">€<?= number_format($cmp, 2) ?></span><?php endif; ?>
          <?php if ($sold !== null): ?><span class="pill" title="Units sold">Sold <?= (int)$sold ?></span><?php endif; ?>
        </div>
        <div class="product-actions">
          <button class="btn btn-cart" type="button" data-action="add-to-cart" data-product-id="<?= $id ?>" data-qty="1">Add to Cart</button>
          <button class="icon-btn" type="button" aria-label="Add to Wishlist" data-action="toggle-wishlist" data-product-id="<?= (int)$p['id'] ?>"></button>
        </div>
      </div>
    </article>
  <?php }
endif;