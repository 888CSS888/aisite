<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$generation_id = $_GET['id'] ?? 0;

// Получаем данные старой генерации
$stmt = $pdo->prepare("
    SELECT original_image_path, prompt, credits_spent 
    FROM generations 
    WHERE id = ? AND user_id = ?
");
$stmt->execute([$generation_id, $_SESSION['user_id']]);
$old_gen = $stmt->fetch();

if (!$old_gen) {
    die("❌ Генерация не найдена");
}

// Проверяем доступ
$stmt = $pdo->prepare("SELECT balance_credits, subscription_status, subscription_expires_at FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$has_access = false;
if ($user['subscription_status'] == 'active') {
    if (strtotime($user['subscription_expires_at']) > time() || !$user['subscription_expires_at']) {
        $has_access = true;
    }
} elseif ($user['balance_credits'] > 0) {
    $has_access = true;
}

if (!$has_access) {
    die("❌ Нет доступа к генерации. Пополните баланс или оформите подписку.");
}

// Путь к оригиналу
$original_path = $old_gen['original_image_path'];
$ext = pathinfo($original_path, PATHINFO_EXTENSION);

// Создаём новый результат
$result_name = 'regenerated_' . bin2hex(random_bytes(8)) . '.' . $ext;
$result_path = 'uploads/result/' . $result_name;

// Копируем оригинал (демо-режим)
copy($original_path, $result_path);

$prompt = $old_gen['prompt'] ?? 'Повтор генерации';

// Сохраняем новую генерацию
$credits_to_spend = ($user['subscription_status'] == 'active') ? 0 : 1;

$stmt = $pdo->prepare("
    INSERT INTO generations (user_id, original_image_path, result_image_path, prompt, credits_spent, status, created_at) 
    VALUES (?, ?, ?, ?, ?, 'completed', NOW())
");
$stmt->execute([$_SESSION['user_id'], $original_path, $result_path, $prompt, $credits_to_spend]);

$new_id = $pdo->lastInsertId();

// Списываем кредиты
if ($credits_to_spend > 0) {
    $pdo->prepare("UPDATE users SET balance_credits = balance_credits - 1 WHERE id = ?")->execute([$_SESSION['user_id']]);
}

// Перенаправляем на результат
header('Location: generate.php?result_id=' . $new_id);
exit;
?>