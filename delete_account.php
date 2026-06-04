<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Анонимизация данных вместо полного удаления (сохраняем статистику)
$pdo->prepare("
    UPDATE users SET 
        email = CONCAT('deleted_', id, '@removed.com'),
        password_hash = '',
        name = 'Deleted User',
        phone = NULL,
        api_key = NULL,
        referral_code = NULL
    WHERE id = ?
")->execute([$user_id]);

// Удаляем сессию
session_destroy();

header('Location: login.php?deleted=1');
exit;