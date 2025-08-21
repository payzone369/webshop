<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../admin/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) { exit('Greška'); }

$code = strtoupper(trim($_POST['code'] ?? ''));
$type = $_POST['discount_type'] ?? 'percentage';
$value = (float)($_POST['value'] ?? 0);
$expires = empty($_POST['expires_at']) ? null : $_POST['expires_at'];
$max_uses = (int)($_POST['max_uses'] ?? 1);

if (empty($code) || $value <= 0) {
    header('Location: ../admin/coupon_new.php?err=validation'); exit;
}

$stmt = $mysqli->prepare("INSERT INTO coupons (code, discount_type, value, expires_at, max_uses) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param('ssdsi', $code, $type, $value, $expires, $max_uses);
$stmt->execute();

header('Location: ../admin/coupons.php?created=1');
exit;