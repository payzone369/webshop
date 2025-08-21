<?php
require __DIR__ . '/../includes/init.php';


header('Content-Type: application/json');

// 1. Verify Request Method and CSRF Token (from header)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    exit;
}
if (!csrf_verify_header()) {
    http_response_code(419);
    echo json_encode(['success' => false, 'error' => 'Invalid form token. Please refresh the page.']);
    exit;
}

// 2. Get and Validate Input
$data = json_decode(file_get_contents('php://input'), true);
$identifier = trim($data['identifier'] ?? '');
$password   = $data['password'] ?? '';

if ($identifier === '' || $password === '') {
    http_response_code(422); // Unprocessable Entity
    echo json_encode(['success' => false, 'error' => 'Please fill in all fields.']);
    exit;
}

// 3. Check Credentials
$stmt = $mysqli->prepare('SELECT id, first_name, last_name, username, email, password_hash, COALESCE(role,"user") role FROM users WHERE email=? OR username=? LIMIT 1');
$stmt->bind_param('ss', $identifier, $identifier);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();


if (!$user || !password_verify($password, $user['password_hash'])) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'error' => 'Invalid credentials.']);
    exit;
}

// 4. Set Session and Prepare Response
session_regenerate_id(true);

$_SESSION['is_logged_in'] = true;
$_SESSION['user_id']      = (int)$user['id'];
$_SESSION['username']     = $user['username'];
$_SESSION['first_name']   = $user['first_name'];
$_SESSION['last_name']    = $user['last_name'];
$_SESSION['user_role']    = $user['role'];

// Generate the new HTML for the navigation bar with the "Profile" link
$navHtml = "<li><a href=\"profile.php\">Profile</a></li>
            <li><a href=\"logout.php\">Logout</a></li>";


echo json_encode([
    'success' => true,
    'navHtml' => $navHtml,
    'role' => $user['role'] // <-- NAJVAŽNIJI DIO
]);
exit;