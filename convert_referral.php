<?php
session_start();
require_once 'config/db.php';

header('Content-Type: application/json');

$stmt = $pdo->prepare("SELECT referral_balance FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$balance = $stmt->fetch()['referral_balance'];

if ($balance > 0) {
    $pdo->prepare("UPDATE users SET balance_credits = balance_credits + ?, referral_balance = 0 WHERE id = ?")
        ->execute([$balance, $_SESSION['user_id']]);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Нет бонусов']);
}