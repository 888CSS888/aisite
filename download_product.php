<?php
session_start();
require_once 'config/db.php';
require_once 'includes/check_auth.php';

$product_id = $_GET['id'] ?? 0;

// Проверяем покупку
$stmt = $pdo->prepare("
    SELECT p.*, pr.name as product_name, pr.file_path 
    FROM purchases p
    JOIN products pr ON p.product_id = pr.id
    WHERE p.user_id = ? AND p.product_id = ? AND p.status = 'completed'
");
$stmt->execute([$_SESSION['user_id'], $product_id]);
$purchase = $stmt->fetch();

if (!$purchase) {
    die("❌ Товар не найден. Возможно, вы его не покупали.");
}

// Увеличиваем счётчик скачиваний
$pdo->prepare("UPDATE purchases SET download_count = download_count + 1 WHERE id = ?")->execute([$purchase['id']]);

// Если есть файл для скачивания
if (!empty($purchase['file_path']) && file_exists($purchase['file_path'])) {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($purchase['file_path']) . '"');
    readfile($purchase['file_path']);
    exit;
}

// Временная заглушка — показываем содержимое
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Скачивание - <?= htmlspecialchars($purchase['product_name']) ?></title>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f0f4f8; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .card { background: white; border-radius: 24px; padding: 40px; text-align: center; max-width: 500px; }
        .btn { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 12px 24px; border-radius: 40px; text-decoration: none; display: inline-block; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="card">
        <h2>📦 <?= htmlspecialchars($purchase['product_name']) ?></h2>
        <p style="margin: 20px 0; color: #64748b;">Спасибо за покупку! Ваш файл готов к скачиванию.</p>
        <p style="margin: 10px 0; font-size: 12px; color: #999;">Загрузка файла начнётся автоматически...</p>
        <a href="javascript:history.back()" class="btn">← Вернуться в магазин</a>
    </div>
    <script>
        // В реальности здесь будет ссылка на файл
        setTimeout(() => {
            alert('В реальной версии здесь будет скачивание файла. Сейчас файл не загружен.');
        }, 1000);
    </script>
</body>
</html>
