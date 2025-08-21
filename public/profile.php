<?php
  // Page meta
  $title = 'My Profile — ByteBazaar';
  $page  = 'profile';
  // Link the specific stylesheets and the new JS for this page
  $extra_css = ['./assets/css/profile.css'];
  $extra_js = ['./assets/js/profile.js']; // New script for dynamic content
  include __DIR__ . '/partials/header.php';

  // Protect this page: redirect to login if user is not logged in
  if (empty($_SESSION['is_logged_in'])) {
      header('Location: login.php');
      exit;
  }

  // Determine which profile section to show on initial page load. Defaults to 'details'.
  $section = $_GET['section'] ?? 'details';
  $userId = (int)($_SESSION['user_id'] ?? 0);
?>

<main id="main" class="section">
  <div class="container">
    <div class="profile-header">
        <h1>My Account</h1>
    </div>

    <div class="profile-layout">
        <aside class="profile-nav-container" aria-label="Profile navigation">
            <nav class="profile-nav">
                <a href="profile.php?section=details" data-section="details" <?= $section === 'details' ? 'class="active"' : '' ?>>
                    Account Details
                </a>
                <a href="profile.php?section=address" data-section="address" <?= $section === 'address' ? 'class="active"' : '' ?>>
                    Shipping Address
                </a>
                <a href="profile.php?section=orders" data-section="orders" <?= $section === 'orders' ? 'class="active"' : '' ?>>
                    Order History
                </a>
                <a href="profile.php?section=wishlist" data-section="wishlist" <?= $section === 'wishlist' ? 'class="active"' : '' ?>>
                    Wishlist
                </a>
            </nav>
        </aside>

        <section id="profile-content" class="profile-content" aria-live="polite" aria-atomic="true">
            <?php
            // This PHP block now renders the correct content on initial page load.
            switch ($section) {
                case 'address':
                    echo '<h2>Shipping Address</h2><p>Your saved shipping addresses will appear here.</p>';
                    break;
                case 'orders':
                    echo '<h2>Order History</h2><p>Your past orders will be listed here.</p>';
                    break;
                case 'wishlist':
                    // --- THIS LOGIC IS NOW DUPLICATED FROM THE API FOR INITIAL LOAD ---
                    echo '<h2>My Wishlist</h2>';
                    $stmt = $mysqli->prepare("
                        SELECT p.id, p.name, p.subtitle, p.price, p.image_url, p.compare_at_price
                        FROM products p
                        JOIN wishlist w ON p.id = w.product_id
                        WHERE w.user_id = ?
                        ORDER BY w.created_at DESC
                    ");
                    $stmt->bind_param('i', $userId);
                    $stmt->execute();
                    $wishlist_products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                    $stmt->close();

                    if (empty($wishlist_products)) {
                        echo '<p class="muted">Your wishlist is empty. Click the heart icon on any product to save it for later.</p>';
                    } else {
                        echo '<div class="product-grid">';
                        foreach ($wishlist_products as $product) {
                            bb_render_card($product);
                        }
                        echo '</div>';
                    }
                    break;
                case 'details':
                default:
                    echo '<h2>Account Details</h2>';
                    echo '<p>Welcome, ' . e($_SESSION['first_name'] ?? 'User') . '!</p>';
                    echo '<p>Here you can view and edit your account information.</p>';
                    break;
            }
            ?>
        </section>
    </div>
  </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
