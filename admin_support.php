<?php
session_start();
require_once 'config/db.php';

// Простая проверка администратора (id = 1)
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != 1) {
    die('Доступ запрещён');
}

// Ответ на сообщение
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    $reply = trim($_POST['reply']);
    $message_id = $_POST['message_id'];
    
    $stmt = $pdo->prepare("UPDATE support_messages SET admin_reply = ?, status = 'answered' WHERE id = ?");
    $stmt->execute([$reply, $message_id]);
    header('Location: admin_support.php');
    exit;
}

// Получаем все сообщения
$stmt = $pdo->query("
    SELECT sm.*, u.name, u.email 
    FROM support_messages sm
    JOIN users u ON sm.user_id = u.id
    ORDER BY sm.created_at DESC
");
$messages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Админ - Поддержка</title>
    <style>
        body { font-family: Arial; background: #f0f0f0; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        .card { background: white; padding: 20px; margin-bottom: 20px; border-radius: 12px; }
        .message { border-left: 4px solid #667eea; margin-bottom: 20px; padding-left: 15px; }
        .reply-form { margin-top: 10px; }
        textarea { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 8px; }
        button { background: #28a745; color: white; padding: 8px 16px; border: none; border-radius: 8px; cursor: pointer; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 12px; }
        .badge-new { background: #fee; color: #c33; }
        .badge-answered { background: #e8f5e9; color: #2e7d32; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📨 Сообщения пользователей</h1>
        
        <?php foreach ($messages as $msg): ?>
            <div class="card">
                <div class="message">
                    <strong><?= htmlspecialchars($msg['name']) ?></strong> (<?= htmlspecialchars($msg['email']) ?>)
                    <span class="badge badge-<?= $msg['status'] ?>"><?= $msg['status'] ?></span>
                    <p><?= nl2br(htmlspecialchars($msg['message'])) ?></p>
                    <small><?= $msg['created_at'] ?></small>
                    
                    <?php if ($msg['admin_reply']): ?>
                        <div style="background: #f0f0f0; padding: 10px; margin-top: 10px; border-radius: 8px;">
                            <strong>Ваш ответ:</strong><br>
                            <?= nl2br(htmlspecialchars($msg['admin_reply'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <form method="POST" class="reply-form">
                    <input type="hidden" name="message_id" value="<?= $msg['id'] ?>">
                    <textarea name="reply" rows="3" placeholder="Ответ пользователю..."></textarea>
                    <button type="submit">📤 Отправить ответ</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>