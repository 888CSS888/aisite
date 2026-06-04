<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once 'includes/check_auth.php';
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Получаем данные пользователя
$stmt = $pdo->prepare("SELECT balance_credits, subscription_status, subscription_expires_at FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Проверка доступа
$has_access = false;
$credits_to_spend = 1;

if ($user['subscription_status'] == 'active') {
    if (strtotime($user['subscription_expires_at']) > time() || !$user['subscription_expires_at']) {
        $has_access = true;
        $credits_to_spend = 0;
    }
} elseif ($user['balance_credits'] > 0) {
    $has_access = true;
}

if (!$has_access) {
    die("❌ Нет доступа к генерации. Пополните баланс или оформите подписку.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo'])) {
    $file = $_FILES['photo'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    
    if (!in_array($ext, $allowed)) {
        die("❌ Разрешены только JPG, PNG, WEBP");
    }
    
    // Создаём папки если нет
    if (!is_dir('uploads/original')) mkdir('uploads/original', 0777, true);
    if (!is_dir('uploads/result')) mkdir('uploads/result', 0777, true);
    
    $original_name = bin2hex(random_bytes(16)) . '.' . $ext;
    $original_path = 'uploads/original/' . $original_name;
    move_uploaded_file($file['tmp_name'], $original_path);
    
    $prompt = trim($_POST['prompt'] ?? '');
    if (empty($prompt)) {
        $prompt = "Улучши качество фото товара для маркетплейса. Сделай фон белым. Улучши освещение.";
    }
    
    // ДЕМО РЕЖИМ (пока без API)
    $result_name = 'result_' . $original_name;
    $result_path = 'uploads/result/' . $result_name;
    copy($original_path, $result_path); // Копируем оригинал как демо
    
    // Сохраняем в историю
    $stmt = $pdo->prepare("INSERT INTO generations (user_id, original_image_path, result_image_path, prompt, credits_spent, status, created_at) VALUES (?, ?, ?, ?, ?, 'completed', NOW())");
    $stmt->execute([$_SESSION['user_id'], $original_path, $result_path, $prompt, $credits_to_spend]);
    
    if ($credits_to_spend > 0) {
        $pdo->prepare("UPDATE users SET balance_credits = balance_credits - 1 WHERE id = ?")->execute([$_SESSION['user_id']]);
    }
    
    // Показываем результат
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Результат</title>
        <style>
            body { font-family: Arial; background: #f0f0f0; padding: 20px; }
            .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
            .images { display: flex; gap: 20px; margin: 20px 0; }
            .image-box { flex: 1; text-align: center; }
            .image-box img { max-width: 100%; border-radius: 10px; }
            .btn { background: #667eea; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 5px; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>✅ Готово!</h1>
            <div class="images">
                <div class="image-box"><h3>До</h3><img src="<?= $original_path ?>"></div>
                <div class="image-box"><h3>После</h3><img src="<?= $result_path ?>"></div>
            </div>
            <a href="dashboard.php" class="btn">← Назад</a>
            <a href="<?= $result_path ?>" download class="btn">📥 Скачать</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Ошибка</title></head>
<body>
    <p>Что-то пошло не так. <a href="dashboard.php">Вернуться</a></p>
</body>
</html>