<?php
require_once __DIR__ . '/../includes/init.php';

// Provjeri je li korisnik ulogiran
if (!isset($_SESSION['is_logged_in'], $_SESSION['user_id'])) {
    flash('error', 'Morate biti prijavljeni da biste ostavili recenziju.');
    header('Location: ../login.php');
    exit;
}

// Provjeri je li metoda POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

// Dohvati i validiraj podatke iz forme
$product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$user_id = (int)$_SESSION['user_id'];
$rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
$title = trim($_POST['title'] ?? '');
$comment = trim($_POST['comment'] ?? '');

// --- Poboljšana validacija s jasnim porukama ---
if (!$product_id) {
    flash('error', 'Greška: ID proizvoda nije pronađen.');
    // Ako nema ID-a, vraćamo na početnu jer ne znamo kamo drugdje
    header('Location: ../index.php');
    exit;
}

if (!$rating || $rating < 1 || $rating > 5 || empty($title)) {
    flash('error', 'Molimo Vas da unesete ocjenu (1-5 zvjezdica) i naslov recenzije.');
    header('Location: ../product.php?id=' . $product_id . '#review-form-container');
    exit;
}

// Spremi u bazu
$stmt = $mysqli->prepare("
    INSERT INTO product_reviews (product_id, user_id, rating, title, comment)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->bind_param('iiiss', $product_id, $user_id, $rating, $title, $comment);

if ($stmt->execute()) {
    flash('success', 'Hvala! Vaša recenzija je uspješno poslana.');
} else {
    flash('error', 'Došlo je do greške prilikom spremanja Vaše recenzije.');
}
$stmt->close();

// Preusmjeri korisnika natrag na stranicu proizvoda
header('Location: ../product.php?id=' . $product_id . '#reviews-section');
exit;