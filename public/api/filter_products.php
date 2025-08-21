<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// Use the same initialization file to get the DB connection and render function
require __DIR__ . '/../includes/init.php';

// --- Read GET parameters from the JavaScript fetch request ---
$category = $_GET['category'] ?? ''; // This will be 'consoles' or 'games'
$q        = trim($_GET['q'] ?? '');
$sort     = $_GET['sort'] ?? 'featured';
// The 'platforms' and 'genres' from the form will be arrays
$activePlatforms = isset($_GET['platforms']) && is_array($_GET['platforms']) ? $_GET['platforms'] : [];
$activeGenres    = isset($_GET['genres']) && is_array($_GET['genres']) ? $_GET['genres'] : [];

// Basic validation
if ($category !== 'games' && $category !== 'consoles') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid category specified.']);
    exit;
}

// --- Build the SQL query dynamically, just like on the PHP pages ---
$where  = ['cat.slug = ?'];
$params = [$category];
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

// Only apply the genre filter if we are on the 'games' page
if ($category === 'games' && $activeGenres) {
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
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to prepare statement.']);
    exit;
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// --- Render the resulting product cards into an HTML string ---
ob_start();
if (!$products) {
    // Provide a consistent empty state message
    echo '<div class="empty" style="grid-column: 1 / -1;"><p>No products found matching your criteria.</p></div>';
} else {
    foreach ($products as $p) {
        // Use the same shared render function for consistency
        bb_render_card($p);
    }
}
$html = ob_get_clean();

// --- Respond with a JSON object containing the HTML and the count ---
echo json_encode([
    'success' => true,
    'html' => $html,
    'count' => count($products)
]);