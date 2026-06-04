<?php
session_start();
require_once 'config/db.php';
require_once 'includes/check_auth.php';

header('Content-Type: application/json');

$stmt = $pdo->prepare("SELECT balance_credits FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$balance = $stmt->fetch();

echo json_encode([
    'balance_credits' => $balance['balance_credits']
]);
?>