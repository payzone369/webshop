<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../admin/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) { exit('Greška'); }

$review_id = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT);

if ($review_id) {
    $stmt = $mysqli->prepare("DELETE FROM product_reviews WHERE id = ?");
    $stmt->bind_param('i', $review_id);
    $stmt->execute();
    $stmt->close();
}
header('Location: ../admin/reviews.php');
exit;