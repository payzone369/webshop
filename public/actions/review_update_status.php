<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../admin/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) { exit('Greška'); }

$review_id = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? '';

if ($review_id && in_array($status, ['approved', 'rejected'])) {
    $stmt = $mysqli->prepare("UPDATE product_reviews SET status = ? WHERE id = ?");
    $stmt->bind_param('si', $status, $review_id);
    $stmt->execute();
    $stmt->close();
}
header('Location: ../admin/reviews.php');
exit;