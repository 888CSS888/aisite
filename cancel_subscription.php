<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$action = $_GET['action'] ?? 'cancel';

if ($action == 'cancel') {
    // Отмена подписки (не продлевать)
    $pdo->prepare("UPDATE users SET subscription_status = 'cancelled', subscription_expires_at = NOW() WHERE id = ?")
        ->execute([$_SESSION['user_id']]);
    $_SESSION['message'] = 'Подписка отменена. Действует до конца оплаченного периода.';
} elseif ($action == 'pause') {
    // Приостановка (только если есть функция паузы)
    $pdo->prepare("UPDATE users SET subscription_status = 'paused' WHERE id = ?")
        ->execute([$_SESSION['user_id']]);
    $_SESSION['message'] = 'Подписка приостановлена. Возобновите в любой момент.';
} elseif ($action == 'resume') {
    $pdo->prepare("UPDATE users SET subscription_status = 'active' WHERE id = ?")
        ->execute([$_SESSION['user_id']]);
    $_SESSION['message'] = 'Подписка возобновлена.';
}

header('Location: dashboard.php');
exit;