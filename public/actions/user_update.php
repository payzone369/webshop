<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../admin/_auth.php';

// Provjera metode i CSRF tokena
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/users.php');
    exit;
}
if (!csrf_verify()) {
    header('Location: ../admin/users.php?err=csrf');
    exit;
}

// Dohvati i validiraj podatke
$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$first_name = trim($_POST['first_name'] ?? '');
$last_name = trim($_POST['last_name'] ?? '');
$role = $_POST['role'] ?? '';
$allowed_roles = ['user', 'admin'];

if (!$user_id || empty($first_name) || empty($last_name) || !in_array($role, $allowed_roles)) {
    header('Location: ../admin/user_edit.php?id=' . $user_id . '&err=validation');
    exit;
}

// Ažuriraj korisnika u bazi
$stmt = $mysqli->prepare("UPDATE users SET first_name = ?, last_name = ?, role = ? WHERE id = ?");
$stmt->bind_param('sssi', $first_name, $last_name, $role, $user_id);
$stmt->execute();
$stmt->close();

// Preusmjeri natrag na listu korisnika s porukom o uspjehu
header('Location: ../admin/users.php?updated=1');
exit;