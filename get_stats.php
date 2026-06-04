<?php
session_start();
require_once 'config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Статистика по дням за последние 30 дней
$stmt = $pdo->prepare("
    SELECT 
        DATE(created_at) as date, 
        COUNT(*) as count,
        SUM(credits_spent) as credits
    FROM generations 
    WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");
$stmt->execute([$user_id]);
$daily_stats = $stmt->fetchAll();

// Всего генераций
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM generations WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_generations = $stmt->fetch()['total'];

// Всего потрачено кредитов
$stmt = $pdo->prepare("SELECT SUM(credits_spent) as total FROM generations WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_credits = $stmt->fetch()['total'] ?? 0;

// Генераций за сегодня
$stmt = $pdo->prepare("
    SELECT COUNT(*) as today 
    FROM generations 
    WHERE user_id = ? AND DATE(created_at) = CURDATE()
");
$stmt->execute([$user_id]);
$today = $stmt->fetch()['today'];

// Текущий баланс
$stmt = $pdo->prepare("SELECT balance_credits FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$balance = $stmt->fetch()['balance_credits'];

echo json_encode([
    'daily' => $daily_stats,
    'total_generations' => $total_generations,
    'total_credits' => $total_credits,
    'today' => $today,
    'balance' => $balance
]);