<?php
class Security {
    
    // Защита от XSS при выводе
    public static function e($string) {
        return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    
    // Валидация email
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    // Очистка имени файла
    public static function sanitizeFilename($filename) {
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        return bin2hex(random_bytes(16)) . '.' . $ext;
    }
    
    // Защита от SQL-инъекций через PDO (будет в database.php)
    
    // Генерация CSRF-токена
    public static function generateCSRFToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    // Проверка CSRF-токена
    public static function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    // Безопасные заголовки
    public static function setSecurityHeaders() {
        header("X-Frame-Options: DENY");
        header("X-Content-Type-Options: nosniff");
        header("X-XSS-Protection: 1; mode=block");
        header("Referrer-Policy: strict-origin-when-cross-origin");
    }
    
    // Логирование подозрительных действий
    public static function log($user_id, $action, $details = '') {
        $log_line = date('Y-m-d H:i:s') . " | User: $user_id | $action | $details" . PHP_EOL;
        file_put_contents(__DIR__ . '/../logs/security.log', $log_line, FILE_APPEND);
    }
}
?>