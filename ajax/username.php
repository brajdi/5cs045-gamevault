<?php
// Tells the register form if a username is free
require __DIR__ . '/../includes/init.php';
header('Content-Type: application/json; charset=utf-8');

$username = trim((string) filter_input(INPUT_GET, 'username'));
$valid = (bool) preg_match('/^[A-Za-z0-9_]{3,30}$/', $username);
$available = false;
if ($valid) {
    $stmt = $pdo->prepare('SELECT 1 FROM gv_members WHERE username = ?');
    $stmt->execute([$username]);
    $available = !$stmt->fetch();
}
echo json_encode(['valid' => $valid, 'available' => $available]);
