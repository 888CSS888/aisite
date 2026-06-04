<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once 'config/db.php';

// Создаём таблицу для сообщений с главной страницы, если её нет
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS contact_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            status ENUM('new', 'read', 'replied') DEFAULT 'new',
            admin_reply TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB
    ");
} catch (PDOException $e) {
    // Таблица уже существует или ошибка
}

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Валидация
    if (empty($name)) {
        $response['message'] = 'Пожалуйста, введите ваше имя';
    } elseif (empty($email)) {
        $response['message'] = 'Пожалуйста, введите ваш email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Введите корректный email адрес';
    } elseif (empty($message)) {
        $response['message'] = 'Пожалуйста, введите сообщение';
    } elseif (strlen($message) < 10) {
        $response['message'] = 'Сообщение должно содержать не менее 10 символов';
    } else {
        // Сохраняем сообщение в БД
        $stmt = $pdo->prepare("
            INSERT INTO contact_messages (name, email, message, status, created_at) 
            VALUES (?, ?, ?, 'new', NOW())
        ");
        
        if ($stmt->execute([$name, $email, $message])) {
            $response['success'] = true;
            $response['message'] = 'Спасибо! Ваше сообщение отправлено. Мы ответим вам в ближайшее время.';
            
            // Отправляем уведомление администратору (если настроен email)
            $admin_email = 'admin@' . $_SERVER['HTTP_HOST'];
            $subject = 'Новое сообщение с сайта от ' . $name;
            $body = "Имя: $name\nEmail: $email\n\nСообщение:\n$message";
            @mail($admin_email, $subject, $body, "From: $email");
        } else {
            $response['message'] = 'Произошла ошибка при отправке. Пожалуйста, попробуйте позже.';
        }
    }
}

// Если запрос через AJAX, возвращаем JSON
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Если обычная отправка формы - редирект
if ($response['success']) {
    $_SESSION['contact_message'] = $response['message'];
    header('Location: index.php#contact');
} else {
    $_SESSION['contact_error'] = $response['message'];
    header('Location: index.php#contact');
}
exit;
?>