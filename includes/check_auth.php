<?php
// Проверка авторизации с поддержкой "Запомнить меня"
if (!isset($_SESSION['user_id'])) {
    // Проверяем cookie
    if (isset($_COOKIE['remember_token'])) {
        require_once __DIR__ . '/../config/db.php';
        $token = $_COOKIE['remember_token'];
        
        $stmt = $pdo->prepare("
            SELECT u.id, u.name, u.email 
            FROM users u 
            JOIN user_sessions us ON u.id = us.user_id 
            WHERE us.session_token = ? AND us.expires_at > NOW()
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            
            // Продлеваем срок действия cookie
            $new_expires = date('Y-m-d H:i:s', strtotime('+30 days'));
            $pdo->prepare("UPDATE user_sessions SET expires_at = ? WHERE session_token = ?")
                ->execute([$new_expires, $token]);
            setcookie('remember_token', $token, time() + 30 * 24 * 60 * 60, '/', '', false, true);
        } else {
            // Невалидный токен - удаляем cookie
            setcookie('remember_token', '', time() - 3600, '/');
        }
    }
    
    // Если всё ещё не авторизован - редирект
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}
?>