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
    
    $stmt = $pdo->prepare("UPDATE contact_messages SET admin_reply = ?, status = 'replied' WHERE id = ?");
    $stmt->execute([$reply, $message_id]);
    header('Location: admin_messages.php');
    exit;
}

// Отметить как прочитанное
if (isset($_GET['mark_read'])) {
    $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?")->execute([$_GET['mark_read']]);
    header('Location: admin_messages.php');
    exit;
}

// Получаем все сообщения
$stmt = $pdo->query("
    SELECT * FROM contact_messages 
    ORDER BY 
        CASE status WHEN 'new' THEN 1 WHEN 'read' THEN 2 ELSE 3 END,
        created_at DESC
");
$messages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Админ - Сообщения с сайта</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        h1 { margin-bottom: 20px; color: #333; }
        .card { background: white; padding: 20px; margin-bottom: 20px; border-radius: 12px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .message { border-left: 4px solid #667eea; margin-bottom: 20px; padding: 15px; background: #fafafa; border-radius: 8px; }
        .message.new { border-left-color: #dc3545; background: #fff5f5; }
        .message.read { border-left-color: #ffc107; }
        .message.replied { border-left-color: #28a745; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .badge-new { background: #dc3545; color: white; }
        .badge-read { background: #ffc107; color: #333; }
        .badge-replied { background: #28a745; color: white; }
        .info { color: #666; font-size: 12px; margin-bottom: 10px; }
        .reply-form { margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee; }
        textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; margin: 10px 0; }
        button { background: #28a745; color: white; padding: 8px 16px; border: none; border-radius: 8px; cursor: pointer; }
        .mark-read { background: #6c757d; font-size: 12px; padding: 4px 12px; margin-left: 10px; text-decoration: none; color: white; border-radius: 12px; }
        .nav { margin-bottom: 20px; }
        .nav a { background: #667eea; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="dashboard.php">← На дашборд</a>
        </div>
        
        <h1>📬 Сообщения с главной страницы</h1>
        
        <?php if (empty($messages)): ?>
            <div class="card" style="text-align: center;">
                <p>Нет сообщений</p>
            </div>
        <?php else: ?>
            <?php foreach ($messages as $msg): ?>
                <div class="message <?= $msg['status'] ?>">
                    <div class="info">
                        <strong><?= htmlspecialchars($msg['name']) ?></strong> 
                        (<?= htmlspecialchars($msg['email']) ?>)
                        <span class="badge badge-<?= $msg['status'] ?>"><?= $msg['status'] ?></span>
                        <?php if ($msg['status'] == 'new'): ?>
                            <a href="?mark_read=<?= $msg['id'] ?>" class="mark-read">Отметить прочитанным</a>
                        <?php endif; ?>
                        <span style="float: right;"><?= $msg['created_at'] ?></span>
                    </div>
                    <p><?= nl2br(htmlspecialchars($msg['message'])) ?></p>
                    
                    <?php if ($msg['admin_reply']): ?>
                        <div style="background: #e8f5e9; padding: 10px; border-radius: 8px; margin-top: 10px;">
                            <strong>📨 Ваш ответ:</strong><br>
                            <?= nl2br(htmlspecialchars($msg['admin_reply'])) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="reply-form">
                        <input type="hidden" name="message_id" value="<?= $msg['id'] ?>">
                        <textarea name="reply" rows="3" placeholder="Ответ пользователю..."></textarea>
                        <button type="submit">📤 Отправить ответ</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>