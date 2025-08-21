<?php  
  $title = 'ByteBazaar — Games & Consoles';
  $page  = 'index';
  include __DIR__ . '/partials/header.php';

  // ---------- Queries ----------
  // Hot (by popularity)
  $hot = $mysqli->query("
    SELECT id, name, subtitle, price, compare_at_price, image_url
    FROM products
    ORDER BY popularity DESC
    LIMIT 4
  ")->fetch_all(MYSQLI_ASSOC);

  // Most Sold (by total qty in order_items) — popularity as tiebreaker
  $most = $mysqli->query("
    SELECT p.id, p.name, p.subtitle, p.price, p.compare_at_price, p.image_url,
           COALESCE(SUM(oi.qty),0) AS sales_count
    FROM products p
    LEFT JOIN order_items oi ON oi.product_id = p.id
    GROUP BY p.id
    ORDER BY sales_count DESC, p.popularity DESC
    LIMIT 4
  ")->fetch_all(MYSQLI_ASSOC);

  // New (by release date)
  $new = $mysqli->query("
    SELECT id, name, subtitle, price, compare_at_price, image_url
    FROM products
    ORDER BY (release_date IS NULL) ASC, release_date DESC
    LIMIT 4
  ")->fetch_all(MYSQLI_ASSOC);
?>
  

<!-- Hero (unchanged) -->
<section class="hero" aria-label="Featured promotion">
  <div class="hero-media" role="img" aria-label="Hero background image of gaming setup"></div>
  <div class="container hero-inner">
    <h1>Play. Level Up. Repeat.</h1>
    <p class="lead">Discover consoles and games at unbeatable prices. Hot drops, exclusive bundles, and new releases every week.</p>
    <div class="hero-cta">
      <a href="consoles.php" class="btn btn-lg">Shop Hot Deals</a>
      <a href="games.php" class="btn btn-lg btn-ghost">Browse New Arrivals</a>
    </div>
    <ul class="hero-badges" aria-label="Benefits">
      <li>🚚 Free shipping over €50</li>
      <li>↩️ 30-day returns</li>
      <li>🔒 Secure checkout</li>
    </ul>
  </div>
</section>

<main id="main">
  <!-- Hot Right Now -->
  <section class="section">
    <div class="container">
      <header class="section-header"><h2>Hot Right Now</h2></header>
      <div class="product-grid">
        <?php if ($hot): foreach ($hot as $p) bb_render_card($p, 'HOT'); else: ?>
          <div class="empty"><p>No hot items yet. Check back soon.</p></div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- Most Sold -->
  <section class="section">
    <div class="container">
      <header class="section-header"><h2>Most Sold</h2></header>
      <div class="product-grid">
        <?php if ($most): foreach ($most as $p) bb_render_card($p, null, (int)$p['sales_count']); else: ?>
          <div class="empty"><p>No sales yet — be the first to order!</p></div>
        <?php endif; ?>
      </div>
    </div>
  </section>


  <!-- New Arrivals -->
  <section class="section">
    <div class="container">
      <header class="section-header"><h2>New Arrivals</h2></header>
      <div class="product-grid">
        <?php if ($new): foreach ($new as $p) bb_render_card($p); else: ?>
          <div class="empty"><p>No new arrivals yet.</p></div>
        <?php endif; ?>
      </div>
    </div>
  </section>

 <!-- Top Categories -->
  <section class="section alt">
    <div class="container">
      <header class="section-header"><h2>Top Categories</h2></header>

      <div class="category-grid">
        <a class="category-tile" href="#">
          <div
            class="tile-media"
            style="
              --bg: url('https://images.unsplash.com/photo-1606813907291-76d9b3f3df9a?q=80&w=1400&auto=format&fit=crop');
            "
          ></div>
          <h3>Consoles</h3>
        </a>
        <a class="category-tile" href="#">
          <div
            class="tile-media"
            style="
              --bg: url('https://images.unsplash.com/photo-1511512578047-dfb367046420?q=80&w=1400&auto=format&fit=crop');
            "
          ></div>
          <h3>Sports & Racing</h3>
        </a>
        <a class="category-tile" href="#">
          <div
            class="tile-media"
            style="
              --bg: url('https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?q=80&w=1400&auto=format&fit=crop');
            "
          ></div>
          <h3>RPG & Adventure</h3>
        </a>
        <a class="category-tile" href="#">
          <div
            class="tile-media"
            style="
              --bg: url('https://images.unsplash.com/photo-1589994965851-d6d3d62f66f0?q=80&w=1400&auto=format&fit=crop');
            "
          ></div>
          <h3>Action</h3>
        </a>
      </div>
    </div>
  </section>

  <!-- Newsletter -->
  <section class="section section-cta">
    <div class="container cta-inner">
      <div class="cta-copy">
        <h2>Don’t miss a drop</h2>
        <p>Get updates on new releases, hot deals, and exclusive bundles.</p>
      </div>
      <form class="cta-form" action="#" method="post" novalidate>
        <label for="email" class="sr-only">Email</label>
        <input
          id="email"
          type="email"
          name="email"
          placeholder="you@example.com"
          autocomplete="email"
          required
        />
        <button class="btn btn-lg" type="submit">Subscribe</button>
      </form>
    </div>
  </section>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>











  



