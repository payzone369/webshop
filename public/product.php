<?php
  // Uključivanje inicijalizacijske datoteke i headera
  $extra_css = ['/project/public/assets/css/product.css'];
  include __DIR__ . '/partials/header.php';

  // --- Funkcija za prikaz 404 stranice ---
function show_404_page($mysqli) {
    http_response_code(404);
    $title = 'Stranica nije pronađena — ByteBazaar';    
    include __DIR__ . '/partials/not_found.php';
    include __DIR__ . '/partials/footer.php';
    exit;
}

// --- Dohvaćanje i validacija ID-a proizvoda ---
$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$product_id) {
    show_404_page($mysqli);
}

  // --- Glavni upit za dohvaćanje podataka o proizvodu ---
  $stmt = $mysqli->prepare("
    SELECT p.*, c.name AS category_name, c.slug AS category_slug
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.id = ?
  ");
  $stmt->bind_param('i', $product_id);
  $stmt->execute();
  $result = $stmt->get_result();
  $product = $result->fetch_assoc();
  $stmt->close();

  // Ako proizvod nije pronađen, prikaži grešku
if (!$product) {
    show_404_page($mysqli);
}

  // --- Dohvaćanje platformi za proizvod ---
  $stmt_plat = $mysqli->prepare("
      SELECT pl.name, pl.slug FROM platforms pl
      JOIN product_platform pp ON pl.id = pp.platform_id
      WHERE pp.product_id = ?
  ");
  $stmt_plat->bind_param('i', $product_id);
  $stmt_plat->execute();
  $platforms = $stmt_plat->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt_plat->close();

  // --- Dohvaćanje žanrova (samo ako je proizvod igra) ---
  $genres = [];
  if ($product['category_slug'] === 'games') {
      $stmt_genre = $mysqli->prepare("
          SELECT g.name, g.slug FROM genres g
          JOIN product_genre pg ON g.id = pg.genre_id
          WHERE pg.product_id = ?
      ");
      $stmt_genre->bind_param('i', $product_id);
      $stmt_genre->execute();
      $genres = $stmt_genre->get_result()->fetch_all(MYSQLI_ASSOC);
      $stmt_genre->close();
  }
  
  // --- Dohvaćanje povezanih proizvoda (iz iste kategorije) ---
  $stmt_related = $mysqli->prepare("
      SELECT id, name, subtitle, price, compare_at_price, image_url
      FROM products
      WHERE category_id = ? AND id != ?
      ORDER BY popularity DESC
      LIMIT 4
  ");
  $stmt_related->bind_param('ii', $product['category_id'], $product_id);
  $stmt_related->execute();
  $related_products = $stmt_related->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt_related->close();

  // --- Dohvaćanje recenzija za proizvod ---
$stmt_reviews = $mysqli->prepare("
    SELECT r.*, u.first_name, u.last_name
    FROM product_reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.product_id = ? AND r.status = 'approved'
    ORDER BY r.created_at DESC
");
$stmt_reviews->bind_param('i', $product_id);
$stmt_reviews->execute();
$reviews = $stmt_reviews->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_reviews->close();

// Izračun prosječne ocjene i broja recenzija
$total_reviews = count($reviews);
$average_rating = 0;
if ($total_reviews > 0) {
    $total_rating = array_sum(array_column($reviews, 'rating'));
    $average_rating = round($total_rating / $total_reviews, 1);
}

// Pomoćna funkcija za generiranje HTML-a za zvjezdice (V2)
function render_stars($rating) {
    // Izračunavamo postotak popunjenosti. Npr. 4.5 od 5 je 90%.
    $percentage = ($rating / 5) * 100;

    // Vraćamo HTML strukturu. Unutarnji div će imati širinu u postotku,
    // što će CSS iskoristiti da prikaže točno popunjene zvjezdice.
    return '
        <div class="stars-outer">
            <div class="stars-inner" style="width: ' . $percentage . '%;"></div>
        </div>
    ';
}

  // --- Postavljanje meta tagova i dodatnog CSS-a/JS-a za stranicu ---
  $title = e($product['name']) . ' — ByteBazaar';
  $page  = $product['category_slug']; // Postavlja 'games' ili 'consoles' kao aktivnu stranicu u navigaciji
  $extra_css = ['/project/public/assets/css/product.css']; // Nova CSS datoteka
?>

<main id="main" class="section">
    <div class="container">
        <div class="product-layout">
            <aside class="product-media">
                <img src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>">
            </aside>

            <section class="product-details">
    <div class="product-meta">
        <a href="<?= e($product['category_slug']) ?>.php" class="category-link"><?= e($product['category_name']) ?></a>
    </div>

    <h1><?= e($product['name']) ?></h1>

    <?php if (!empty($product['subtitle'])): ?>
        <p class="subtitle muted"><?= e($product['subtitle']) ?></p>
    <?php endif; ?>

    <div class="rating-summary">
    <?php if ($total_reviews > 0): ?>
        <span class="average-rating-number"><?= e($average_rating) ?></span>
        <?= render_stars($average_rating) ?>
        <a href="#reviews-section" class="review-count">(<?= $total_reviews ?> recenzija)</a>
    <?php else: ?>
        <span class="review-count">Nema recenzija</span>
    <?php endif; ?>
</div>

    <?php if (!empty($platforms) || !empty($genres)): ?>
    <div class="meta-tags-box">
        <?php foreach($platforms as $p): ?>
            <span class="meta-tag platform"><?= e($p['name']) ?></span>
        <?php endforeach; ?>
        <?php foreach($genres as $g): ?>
            <span class="meta-tag genre"><?= e($g['name']) ?></span>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="price-box">
        <span class="price">€<?= number_format($product['price'], 2) ?></span>
        <?php if (!empty($product['compare_at_price'])): ?>
            <span class="price-old">€<?= number_format($product['compare_at_price'], 2) ?></span>
        <?php endif; ?>

        <button 
                type="button" 
                class="icon-btn wishlist-btn" 
                title="Dodaj na listu želja"
                aria-label="Dodaj na listu želja"
                data-action="toggle-wishlist"
                data-product-id="<?= (int)$product['id'] ?>"
           ></button>
    </div>
    
    <div class="purchase-actions">
        <div class="add-to-cart-form">
            <div class="qty-control">
                <label for="qty" class="sr-only">Količina</label>
                <input type="number" id="qty" name="qty" value="1" min="1" max="99" class="qty-input">
            </div>
            <button type="button" class="btn btn-cart" data-action="add-to-cart" data-product-id="<?= (int)$product['id'] ?>">
              Dodaj u košaricu
            </button>
        </div>        
    </div>

    <?php if (!empty($product['description'])): ?>
        <div class="description">
            <h2>Opis proizvoda</h2>
            <p><?= nl2br(e($product['description'])) ?></p>
        </div>
    <?php endif; ?>

</section>
        </div>
    </div>
</main>

<section id="reviews-section" class="section reviews-section">
    <div class="container">
        <header class="section-header">
            <h2>Recenzije kupaca</h2>
        </header>

        <?php if (isset($_SESSION['is_logged_in'])): ?>
            <div class="review-form-container">
                <h4>Napišite svoju recenziju</h4>
                <form action="api/submit_review.php" method="POST" class="review-form">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <div class="form-group rating-group">
                        <label>Vaša ocjena</label>
                        <div class="star-rating-input">
                            <input type="radio" id="star5" name="rating" value="5" required/><label for="star5" title="5 stars">★</label>
                            <input type="radio" id="star4" name="rating" value="4" required/><label for="star4" title="4 stars">★</label>
                            <input type="radio" id="star3" name="rating" value="3" required/><label for="star3" title="3 stars">★</label>
                            <input type="radio" id="star2" name="rating" value="2" required/><label for="star2" title="2 stars">★</label>
                            <input type="radio" id="star1" name="rating" value="1" required/><label for="star1" title="1 star">★</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="review-title">Naslov recenzije</label>
                        <input type="text" id="review-title" name="title" class="form-control" required required maxlength="50">
                    </div>
                    <div class="form-group">
                        <label for="review-comment">Vaš komentar</label>
                        <textarea id="review-comment" name="comment" rows="4" class="form-control" maxlength="2000"></textarea>
                    </div>
                    <button type="submit" class="btn btn-review">Pošalji recenziju</button>
                </form>
            </div>
        <?php else: ?>
            <p class="muted">Morate biti <a href="login.php">prijavljeni</a> da biste ostavili recenziju.</p>
        <?php endif; ?>


        <div class="review-list">
            <?php if (empty($reviews)): ?>
                <p class="muted">Za ovaj proizvod još nema recenzija. Budite prvi!</p>
            <?php else: foreach ($reviews as $review): ?>
                <article class="review-card">
                    <div class="review-header">
                        <?= render_stars($review['rating']) ?>
                        <span class="review-author"><?= e($review['first_name']) ?> <?= e(substr($review['last_name'], 0, 1)) ?>.</span>
                        <time class="review-date" datetime="<?= date('Y-m-d', strtotime($review['created_at'])) ?>">
                            <?= date('d.m.Y.', strtotime($review['created_at'])) ?>
                        </time>
                    </div>
                    <div class="review-body">
                        <h4><?= e($review['title']) ?></h4>
                        <p><?= nl2br(e($review['comment'])) ?></p>
                    </div>
                </article>
            <?php endforeach; endif; ?>
        </div>
    </div>
</section>

<?php if (!empty($related_products)): ?>
<section class="section alt">
    <div class="container">
        <header class="section-header">
            <h2>Povezani proizvodi</h2>
        </header>
        <div class="product-grid">
            <?php foreach ($related_products as $p) bb_render_card($p); ?>
        </div>
    </div>
</section>
<?php endif; ?>


<?php
  // Uključivanje podnožja stranice (footer)
  include __DIR__ . '/partials/footer.php';
?>