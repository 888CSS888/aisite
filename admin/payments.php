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
$status_filter = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$query = "
    SELECT p.*, u.name, u.email, pc.code as promocode_used 
    FROM payments p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN promocodes pc ON p.promocode_id = pc.id
    WHERE 1=1
";
$params = [];

if ($status_filter && $status_filter != 'all') {
    $query .= " AND p.status = ?";
    $params[] = $status_filter;
}
if ($date_from) {
    $query .= " AND DATE(p.created_at) >= ?";
    $params[] = $date_from;
}
if ($date_to) {
    $query .= " AND DATE(p.created_at) <= ?";
    $params[] = $date_to;
}

$query .= " ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Статистика
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'success' THEN amount_rub ELSE 0 END) as total_success,
        COUNT(CASE WHEN status = 'success' THEN 1 END) as count_success
    FROM payments
")->fetch();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Платежи - Админ-панель</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 100%);
            min-height: 100vh;
        }
        .admin-container { display: flex; min-height: 100vh; }
        
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            overflow-y: auto;
            z-index: 100;
        }
        .sidebar-header { padding: 30px 24px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h2 { font-size: 24px; background: linear-gradient(135deg, #a855f7, #667eea); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .sidebar-nav { padding: 24px; }
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            border-radius: 12px;
            margin-bottom: 8px;
            transition: all 0.3s ease;
        }
        .sidebar-nav a i { width: 24px; font-size: 18px; }
        .sidebar-nav a:hover { background: rgba(255,255,255,0.1); color: white; }
        .sidebar-nav a.active { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .sidebar-footer { position: absolute; bottom: 0; left: 0; right: 0; padding: 24px; border-top: 1px solid rgba(255,255,255,0.1); }
        .sidebar-footer a { color: rgba(255,255,255,0.7); text-decoration: none; display: flex; align-items: center; gap: 12px; margin-top: 10px; }
        
        .main-content { flex: 1; margin-left: 280px; padding: 30px; }
        .top-bar { background: white; border-radius: 20px; padding: 20px 30px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 25px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 20px; padding: 25px; text-align: center; }
        .stat-number { font-size: 36px; font-weight: 800; background: linear-gradient(135deg, #667eea, #764ba2); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .card { background: white; border-radius: 20px; padding: 25px; margin-bottom: 25px; }
        .card h2 { margin-bottom: 20px; font-size: 20px; }
        .filters { display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 20px; align-items: flex-end; }
        .filter-group { display: flex; flex-direction: column; gap: 5px; }
        .filter-group input, .filter-group select { padding: 8px 12px; border: 2px solid #e2e8f0; border-radius: 12px; font-family: inherit; }
        .btn { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 8px 16px; border-radius: 10px; text-decoration: none; border: none; cursor: pointer; }
        .btn-danger { background: linear-gradient(135deg, #ef476f, #c1121f); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; font-weight: 600; }
        .status-success { color: #06d6a0; font-weight: 600; }
        .status-pending { color: #f8961e; font-weight: 600; }
        .status-failed { color: #ef476f; font-weight: 600; }
        .table-wrapper { overflow-x: auto; }
        
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-magic"></i> AI Card</h2>
                <p>Админ-панель</p>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php"><i class="fas fa-tachometer-alt"></i><span>Обзор</span></a>
                <a href="users.php"><i class="fas fa-users"></i><span>Пользователи</span></a>
                <a href="payments.php" class="active"><i class="fas fa-credit-card"></i><span>Платежи</span></a>
                <a href="promocodes.php"><i class="fas fa-ticket-alt"></i><span>Промокоды</span></a>
            </nav>
            <div class="sidebar-footer">
                <a href="../dashboard.php"><i class="fas fa-arrow-left"></i><span>На сайт</span></a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i><span>Выйти</span></a>
            </div>
        </aside>
        
        <main class="main-content">
            <div class="top-bar">
                <h1><i class="fas fa-credit-card"></i> Управление платежами</h1>
                <span style="background: #e2e8f0; padding: 8px 16px; border-radius: 40px;"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card"><div class="stat-number"><?= number_format($stats['total_success'] ?? 0, 0, '', ' ') ?> ₽</div><div>Общая выручка</div></div>
                <div class="stat-card"><div class="stat-number"><?= $stats['count_success'] ?? 0 ?></div><div>Успешных платежей</div></div>
                <div class="stat-card"><div class="stat-number"><?= $stats['total'] ?? 0 ?></div><div>Всего транзакций</div></div>
            </div>
            
            <div class="card">
                <h2>Фильтры</h2>
                <form method="GET" class="filters">
                    <div class="filter-group"><label>Статус</label><select name="status"><option value="all">Все</option><option value="success">Успешные</option><option value="pending">В обработке</option><option value="failed">Ошибка</option></select></div>
                    <div class="filter-group"><label>Дата от</label><input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>"></div>
                    <div class="filter-group"><label>Дата до</label><input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>"></div>
                    <div class="filter-group"><button type="submit" class="btn">Применить</button></div>
                    <div class="filter-group"><a href="payments.php" class="btn" style="background: #6c757d;">Сбросить</a></div>
                </form>
            </div>
            
            <div class="card">
                <h2><i class="fas fa-list"></i> Список платежей</h2>
                <div class="table-wrapper">
                    <table>
                        <thead><tr><th>ID</th><th>Дата</th><th>Пользователь</th><th>Сумма</th><th>Тип</th><th>Кредитов</th><th>Промокод</th><th>Статус</th></tr></thead>
                        <tbody>
                            <?php if (empty($payments)): ?>
                                <tr><td colspan="8" style="text-align: center;">Нет платежей</td></tr>
                            <?php else: ?>
                                <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td><?= $p['id'] ?></td>
                                    <td><?= date('d.m.Y H:i', strtotime($p['created_at'])) ?></td>
                                    <td><?= htmlspecialchars($p['name']) ?><br><small><?= htmlspecialchars($p['email']) ?></small></td>
                                    <td><strong><?= number_format($p['amount_rub'], 0, '', ' ') ?> ₽</strong></td>
                                    <td><?= $p['type'] == 'subscription' ? 'Подписка' : 'Разовое' ?></td>
                                    <td><?= $p['credits_added'] == -1 ? 'Безлимит' : $p['credits_added'] ?></td>
                                    <td><?= htmlspecialchars($p['promocode_used'] ?? '—') ?></td>
                                    <td class="status-<?= $p['status'] ?>"><?= $p['status'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>