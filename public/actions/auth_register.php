<?php
require __DIR__ . '/project/public/includes/init.php';
header('Content-Type: application/json');

// 1. Verify Request Method and CSRF Token (from header)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'errors' => ['Method not allowed.']]);
    exit;
}
if (!csrf_verify_header()) {
    http_response_code(419);
    echo json_encode(['success' => false, 'errors' => ['Invalid form token. Please refresh the page.']]);
    exit;
}

// 2. Get and Validate Input
$data = json_decode(file_get_contents('php://input'), true);
$first = trim($data['first_name'] ?? '');
$last  = trim($data['last_name'] ?? '');
$user  = trim($data['username'] ?? '');
$email = trim($data['email'] ?? '');
$pw    = $data['password'] ?? '';
$pw2   = $data['password_confirm'] ?? '';

$errors = [];
if (empty($first) || empty($last) || empty($user) || empty($email) || empty($pw) || empty($pw2)) {
    $errors[] = 'Please fill in all required fields.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please provide a valid email address.';
}
if (strlen($user) < 3) {
    $errors[] = 'Username must be at least 3 characters long.';
}
if ($pw !== $pw2) {
    $errors[] = 'Passwords do not match.';
}
if (strlen($pw) < 8 || !preg_match('/[A-Z]/', $pw) || !preg_match('/[a-z]/', $pw) || !preg_match('/\d/', $pw)) {
    $errors[] = 'Password must be at least 8 characters and include an uppercase letter, a lowercase letter, and a number.';
}

// 3. Check for Uniqueness if basic validation passes
if (empty($errors)) {
    $chk = $mysqli->prepare('SELECT 1 FROM users WHERE email=? OR username=? LIMIT 1');
    $chk->bind_param('ss', $email, $user);
    $chk->execute();
    if ($chk->get_result()->fetch_row()) {
        $errors[] = 'That email or username is already in use.';
    }
    $chk->close();
}

// 4. If there are any errors, respond and exit
if (!empty($errors)) {
    http_response_code(422); // Unprocessable Entity
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// 5. Create User and Log In
$hash = password_hash($pw, PASSWORD_DEFAULT);
$stmt = $mysqli->prepare('INSERT INTO users (first_name, last_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?, "user")');
$stmt->bind_param('sssss', $first, $last, $user, $email, $hash);
$stmt->execute();
$uid = $stmt->insert_id;
$stmt->close();

// Log the new user in immediately
session_regenerate_id(true);
$_SESSION['is_logged_in'] = true;
$_SESSION['user_id']      = (int)$uid;
$_SESSION['username']     = $user;
$_SESSION['first_name']   = $first;
$_SESSION['last_name']    = $last;
$_SESSION['user_role']    = 'user';

echo json_encode(['success' => true, 'redirect' => 'index.php']);
exit;
