<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../includes/init.php';

// Protect this endpoint
if (empty($_SESSION['is_logged_in']) || empty($_SESSION['user_id'])) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'html' => '<p>You must be logged in to view this content.</p>']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$section = $_GET['section'] ?? 'details';

// Use output buffering to capture the HTML for the response
ob_start();

// This switch statement generates the content for each section
switch ($section) {
    case 'address':
        echo '<h2>Shipping Address</h2><p>Your saved shipping addresses will appear here.</p>';
        break;
    case 'orders':
        echo '<h2>Order History</h2><p>Your past orders will be listed here.</p>';
        break;
    case 'wishlist':
        // --- NEW LOGIC TO RENDER THE WISHLIST ---
        echo '<h2>My Wishlist</h2>';

        // Fetch all products that exist in the user's wishlist table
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
            // Use the same product grid class for consistent styling
            echo '<div class="product-grid">';
            foreach ($wishlist_products as $product) {
                // Render each product using the shared card function from init.php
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

$html = ob_get_clean();

// Respond with a JSON object containing the generated HTML
echo json_encode(['success' => true, 'html' => $html]);
