<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$payment_id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("
    SELECT p.*, u.name, u.email 
    FROM payments p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.id = ? AND p.user_id = ?
");
$stmt->execute([$payment_id, $_SESSION['user_id']]);
$payment = $stmt->fetch();

if (!$payment) {
    die('Чек не найден');
}

// Простой HTML-чек (можно сохранить как PDF через браузер)
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Чек №<?= $payment['id'] ?></title>
    <style>
        body { font-family: Arial; padding: 50px; }
        .receipt { max-width: 400px; margin: 0 auto; border: 1px solid #ddd; padding: 30px; border-radius: 12px; }
        .header { text-align: center; border-bottom: 1px solid #eee; padding-bottom: 20px; margin-bottom: 20px; }
        .total { font-size: 24px; font-weight: bold; color: #28a745; margin: 20px 0; }
        button { background: #667eea; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="header">
            <h2>📦 AI Card Generator</h2>
            <p>Электронный чек</p>
        </div>
        <p><strong>Чек №:</strong> <?= $payment['id'] ?></p>
        <p><strong>Дата:</strong> <?= date('d.m.Y H:i', strtotime($payment['created_at'])) ?></p>
        <p><strong>Плательщик:</strong> <?= htmlspecialchars($payment['name']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($payment['email']) ?></p>
        <p><strong>Услуга:</strong> Пополнение баланса (<?= $payment['credits_added'] == -1 ? 'Подписка' : $payment['credits_added'] . ' кредитов' ?>)</p>
        <div class="total">Сумма: <?= $payment['amount_rub'] ?> ₽</div>
        <p style="text-align: center; margin-top: 20px;">
            <button onclick="window.print()">🖨️ Печать / Сохранить PDF</button>
        </p>
    </div>
</body>
</html>