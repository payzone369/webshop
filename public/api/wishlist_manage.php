<?php
declare(strict_types=1);

// Set the content type to JSON for all responses.
header('Content-Type: application/json; charset=utf-8');

// Include session, database connection, and helpers.
require __DIR__ . '/../includes/init.php';

// This API is for logged-in users only.
if (empty($_SESSION['is_logged_in']) || empty($_SESSION['user_id'])) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'error' => 'Authentication required.']);
    exit;
}

// Get the current user's ID from the session.
$userId = (int)$_SESSION['user_id'];
// Get the HTTP method used for the request.
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';


if ($method === 'POST') {
    // This block handles ADDING or REMOVING items from the wishlist.

    // Verify the CSRF token to prevent cross-site request forgery.
    if (!csrf_verify_header()) {
        http_response_code(419); // Session expired / invalid token
        echo json_encode(['success' => false, 'error' => 'Invalid CSRF token.']);
        exit;
    }

    // Get the request body and decode it from JSON.
    $data = json_decode(file_get_contents('php://input'), true);
    $productId = isset($data['product_id']) ? (int)$data['product_id'] : 0;
    $action = $data['action'] ?? '';

    // Validate that the product ID is valid.
    if ($productId <= 0) {
        http_response_code(422); // Unprocessable Entity
        echo json_encode(['success' => false, 'error' => 'Invalid product ID.']);
        exit;
    }

    $success = false;

    if ($action === 'add') {
        // Use INSERT IGNORE to safely add an item. It will not fail if the item already exists.
        $stmt = $mysqli->prepare("INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $stmt->bind_param('ii', $userId, $productId);
        $stmt->execute();
        // Success is true if there wasn't a database error.
        $success = $stmt->affected_rows >= 0;
        $stmt->close();

    } elseif ($action === 'remove') {
        // Prepare a statement to delete the item.
        $stmt = $mysqli->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param('ii', $userId, $productId);
        $stmt->execute();
        // CORRECTED: Success is ONLY true if a row was actually deleted.
        $success = $stmt->affected_rows > 0;
        $stmt->close();

    } else {
        // Handle cases where the action is not 'add' or 'remove'.
        http_response_code(400); // Bad Request
        echo json_encode(['success' => false, 'error' => 'Invalid action specified.']);
        exit;
    }

    echo json_encode(['success' => $success]);

} elseif ($method === 'GET') {
    // This block handles FETCHING the user's current wishlist.
    
    $stmt = $mysqli->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Fetch all product IDs into a simple array.
    $wishlist_ids = array_map(fn($row) => $row['product_id'], $result->fetch_all(MYSQLI_ASSOC));
    $stmt->close();

    echo json_encode(['success' => true, 'wishlist' => $wishlist_ids]);
}