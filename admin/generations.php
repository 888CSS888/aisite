<?php
session_start();
require_once '../config/db.php';

// Проверка администратора
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();

if (!$admin || $admin['is_admin'] != 1) {
    die('Доступ запрещён');
}

// Фильтры
$user_filter = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$query = "
    SELECT g.*, u.name, u.email 
    FROM generations g
    JOIN users u ON g.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($user_filter) {
    $query .= " AND g.user_id = ?";
    $params[] = $user_filter;
}
if ($date_from) {
    $query .= " AND DATE(g.created_at) >= ?";
    $params[] = $date_from;
}
if ($date_to) {
    $query .= " AND DATE(g.created_at) <= ?";
    $params[] = $date_to;
}

$query .= " ORDER BY g.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$generations = $stmt->fetchAll();

// Статистика
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(credits_spent) as total_credits,
        COUNT(DISTINCT user_id) as unique_users
    FROM generations
")->fetch();

// Список пользователей для фильтра
$users = $pdo->query("SELECT id, name, email FROM users ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Генерации - Админ-панель</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        h1 { margin-bottom: 20px; }
        .nav { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .nav a { background: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; color: #667eea; }
        .nav a.active { background: #667eea; color: white; }
        .stats { display: flex; gap: 20px; margin-bottom: 20px; flex-wrap: wrap; }
        .stat-card { background: white; padding: 15px 25px; border-radius: 12px; flex: 1; min-width: 150px; }
        .stat-number { font-size: 28px; font-weight: bold; color: #667eea; }
        .filters { background: white; padding: 15px; border-radius: 12px; margin-bottom: 20px; display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end; }
        .filter-group { display: flex; flex-direction: column; gap: 5px; }
        .filter-group label { font-size: 12px; color: #666; }
        .filter-group input, .filter-group select { padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; min-width: 150px; }
        button { background: #667eea; color: white; padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer; }
        table { width: 100%; background: white; border-radius: 12px; overflow: hidden; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; }
        .preview-img { width: 40px; height: 40px; object-fit: cover; border-radius: 4px; cursor: pointer; }
        .status-completed { color: #28a745; }
        .status-pending { color: #ffc107; }
        .status-failed { color: #dc3545; }
        .btn-delete { background: #dc3545; color: white; padding: 4px 8px; border-radius: 4px; text-decoration: none; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🖼️ Управление генерациями</h1>
        
        <div class="nav">
            <a href="index.php">📊 Обзор</a>
            <a href="users.php">👥 Пользователи</a>
            <a href="payments.php">💳 Платежи</a>
            <a href="generations.php" class="active">🖼️ Генерации</a>
            <a href="promocodes.php">🎫 Промокоды</a>
        </div>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?= number_format($stats['total'] ?? 0) ?></div>
                <div>Всего генераций</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= number_format($stats['total_credits'] ?? 0) ?></div>
                <div>Потрачено кредитов</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $stats['unique_users'] ?? 0 ?></div>
                <div>Активных пользователей</div>
            </div>
        </div>
        
        <form method="GET" class="filters">
            <div class="filter-group">
                <label>Пользователь</label>
                <select name="user_id">
                    <option value="">Все</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= $user_filter == $u['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['name'] ?? $u['email']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Дата от</label>
                <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>">
            </div>
            <div class="filter-group">
                <label>Дата до</label>
                <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>">
            </div>
            <div class="filter-group">
                <label>&nbsp;</label>
                <button type="submit">🔍 Применить</button>
            </div>
            <div class="filter-group">
                <label>&nbsp;</label>
                <a href="generations.php" style="padding: 8px 16px; background: #6c757d; color: white; border-radius: 6px; text-decoration: none;">Сбросить</a>
            </div>
        </form>
        
        <table>
            <thead>
                <tr><th>ID</th><th>Дата</th><th>Пользователь</th><th>Промпт</th><th>Кредитов</th><th>Статус</th><th>Действия</th></tr>
            </thead>
            <tbody>
                <?php foreach ($generations as $g): ?>
                <tr>
                    <td><?= $g['id'] ?></td>
                    <td><?= date('d.m.Y H:i', strtotime($g['created_at'])) ?></td>
                    <td><?= htmlspecialchars($g['name'] ?? $g['email']) ?><br><small>ID: <?= $g['user_id'] ?></small></td>
                    <td><?= mb_strimwidth(htmlspecialchars($g['prompt'] ?? ''), 0, 50, '...') ?></td>
                    <td><?= $g['credits_spent'] ?></td>
                    <td class="status-<?= $g['status'] ?>"><?= $g['status'] ?></td>
                    <td>
                        <a href="../<?= $g['result_image_path'] ?>" target="_blank" style="margin-right: 10px;">👁️</a>
                        <a href="?delete=<?= $g['id'] ?>" class="btn-delete" onclick="return confirm('Удалить генерацию?')">🗑</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($generations)): ?>
                    <tr><td colspan="7" style="text-align: center;">Нет генераций</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>