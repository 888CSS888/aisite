<?php
session_start();
require_once 'config/db.php';
require_once 'includes/check_auth.php';

$product_id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_active = 1");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    die("❌ Товар не найден");
}

// Проверяем, не покупал ли уже
$stmt = $pdo->prepare("SELECT * FROM purchases WHERE user_id = ? AND product_id = ? AND status = 'completed'");
$stmt->execute([$_SESSION['user_id'], $product_id]);
$existing = $stmt->fetch();

if ($existing) {
    // Уже куплено — перенаправляем на скачивание
    header("Location: download_product.php?id=$product_id");
    exit;
}

// Создаём покупку
$stmt = $pdo->prepare("INSERT INTO purchases (user_id, product_id, amount, status) VALUES (?, ?, ?, 'completed')");
$stmt->execute([$_SESSION['user_id'], $product_id, $product['price']]);

// Перенаправляем на скачивание
header("Location: download_product.php?id=$product_id");
exit;
?>
