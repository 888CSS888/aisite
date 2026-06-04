<?php
session_start();
require_once 'config/db.php';
require_once 'includes/check_auth.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$reason = $data['reason'] ?? '';
$comment = $data['comment'] ?? '';

if (empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Укажите причину возврата']);
    exit;
}

// Получаем данные пользователя
$stmt = $pdo->prepare("SELECT name, email, balance_credits FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Сохраняем заявку в БД
$stmt = $pdo->prepare("
    CREATE TABLE IF NOT EXISTS refund_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        user_name VARCHAR(100),
        user_email VARCHAR(255),
        reason VARCHAR(255),
        comment TEXT,
        balance_credits INT,
        status ENUM('new', 'processing', 'completed', 'rejected') DEFAULT 'new',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");
$stmt->execute();

$stmt = $pdo->prepare("
    INSERT INTO refund_requests (user_id, user_name, user_email, reason, comment, balance_credits, status) 
    VALUES (?, ?, ?, ?, ?, ?, 'new')
");
$stmt->execute([
    $_SESSION['user_id'],
    $user['name'],
    $user['email'],
    $reason,
    $comment,
    $user['balance_credits']
]);

// Отправляем уведомление администратору (на email)
$to = 'admin@' . $_SERVER['HTTP_HOST'];
$subject = 'Новый запрос на возврат от ' . $user['name'];
$message = "
    Поступил новый запрос на возврат средств:
    
    Пользователь: {$user['name']} ({$user['email']})
    Причина: $reason
    Комментарий: $comment
    Остаток кредитов: {$user['balance_credits']}
    
    Для обработки зайдите в админ-панель.
";
$headers = 'From: no-reply@' . $_SERVER['HTTP_HOST'];

@mail($to, $subject, $message, $headers);

echo json_encode([
    'success' => true, 
    'message' => 'Запрос отправлен! Мы свяжемся с вами в течение 3 рабочих дней.'
]);
?>
