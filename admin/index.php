<?php
session_start();
require_once '../config/db.php';

// Проверка администратора
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Добавляем колонку is_admin если её нет
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN is_admin TINYINT DEFAULT 0");
} catch (PDOException $e) {
    // Колонка уже существует
}

$stmt = $pdo->prepare("SELECT is_admin, email FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();

// Проверяем, является ли пользователь администратором
$is_admin = ($admin['is_admin'] == 1) || ($admin['email'] == 'admin@localhost');

if (!$is_admin) {
    die('Доступ запрещён. Только для администратора.');
}

// Статистика
$stats = [];

// Общее количество пользователей
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$stats['users'] = $stmt->fetch()['count'];

// Активные подписки
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE subscription_status = 'active'");
$stats['subscriptions'] = $stmt->fetch()['count'];

// Всего генераций
$stmt = $pdo->query("SELECT COUNT(*) as count FROM generations");
$stats['generations'] = $stmt->fetch()['count'];

// Сумма платежей
$stmt = $pdo->query("SELECT SUM(amount_rub) as total FROM payments WHERE status = 'success'");
$stats['revenue'] = $stmt->fetch()['total'] ?? 0;

// Новые сообщения в чате
$stmt = $pdo->query("SELECT COUNT(*) as count FROM support_messages WHERE status = 'new'");
$stats['new_messages'] = $stmt->fetch()['count'] ?? 0;

// Новые сообщения с сайта
$stmt = $pdo->query("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'new'");
$stats['new_contacts'] = $stmt->fetch()['count'] ?? 0;

// Последние 5 пользователей
$stmt = $pdo->query("SELECT id, email, name, created_at FROM users ORDER BY created_at DESC LIMIT 5");
$recent_users = $stmt->fetchAll();

// Последние 5 платежей
$stmt = $pdo->query("
    SELECT p.*, u.name, u.email 
    FROM payments p 
    JOIN users u ON p.user_id = u.id 
    ORDER BY p.created_at DESC LIMIT 5
");
$recent_payments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 100%);
            min-height: 100vh;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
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

        .sidebar-header {
            padding: 30px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h2 {
            font-size: 24px;
            background: linear-gradient(135deg, #a855f7, #667eea);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.7;
            margin-top: 8px;
        }

        .sidebar-nav {
            padding: 24px;
        }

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

        .sidebar-nav a i {
            width: 24px;
            font-size: 18px;
        }

        .sidebar-nav a:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .sidebar-nav a.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 4px 15px rgba(102,126,234,0.3);
        }

        .sidebar-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 24px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-footer a {
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
        }

        .top-bar {
            background: white;
            border-radius: 20px;
            padding: 20px 30px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .top-bar h1 {
            font-size: 28px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .stat-number {
            font-size: 36px;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .stat-label {
            color: #64748b;
            margin-top: 10px;
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .card h2 {
            margin-bottom: 20px;
            font-size: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #f8fafc;
            font-weight: 600;
            color: #1e293b;
        }

        tr:hover {
            background: #f8fafc;
        }

        .btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 8px 16px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.3);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef476f, #c1121f);
        }

        .logout-btn {
            background: #ef476f;
            color: white;
            padding: 8px 20px;
            border-radius: 40px;
            text-decoration: none;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
            .top-bar {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .table-wrapper {
                overflow-x: auto;
            }
        }
   </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-magic"></i> AI Card</h2>
                <p>Админ-панель</p>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php" class="active">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Обзор</span>
                </a>
                <a href="users.php">
                    <i class="fas fa-users"></i>
                    <span>Пользователи</span>
                </a>
                <a href="payments.php">
                    <i class="fas fa-credit-card"></i>
                    <span>Платежи</span>
                </a>
                <a href="refunds.php">
                    <i class="fas fa-credit-card"></i>
                    <span>Заявки на возврат</span>
                </a>
                <a href="promocodes.php">
                    <i class="fas fa-ticket-alt"></i>
                    <span>Промокоды</span>
                </a>
            </nav>
            <div class="sidebar-footer">
                <a href="../dashboard.php">
                    <i class="fas fa-arrow-left"></i>
                    <span>На сайт</span>
                </a>
                <a href="../logout.php" style="margin-top: 15px;">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Выйти</span>
                </a>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="top-bar">
                <h1><i class="fas fa-chart-line"></i> Панель управления</h1>
                <div>
                    <span style="background: #e2e8f0; padding: 8px 16px; border-radius: 40px;">
                        <i class="fas fa-user-shield"></i> <?= htmlspecialchars($_SESSION['user_name']) ?>
                    </span>
                </div>
            </div>
            
            <!-- Статистика -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?= $stats['users'] ?></div>
                    <div class="stat-label">Пользователей</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $stats['subscriptions'] ?></div>
                    <div class="stat-label">Активных подписок</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $stats['generations'] ?></div>
                    <div class="stat-label">Всего генераций</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($stats['revenue'], 0, '', ' ') ?> ₽</div>
                    <div class="stat-label">Выручка</div>
                </div>
            </div>
            
            <!-- Новые пользователи -->
            <div class="card">
                <h2><i class="fas fa-user-plus"></i> Новые пользователи</h2>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr><th>ID</th><th>Email</th><th>Имя</th><th>Дата</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_users as $u): ?>
                            <tr><td><?= $u['id'] ?></td><td><?= htmlspecialchars($u['email']) ?></td><td><?= htmlspecialchars($u['name']) ?></td><td><?= date('d.m.Y', strtotime($u['created_at'])) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Последние платежи -->
            <div class="card">
                <h2><i class="fas fa-history"></i> Последние платежи</h2>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr><th>ID</th><th>Пользователь</th><th>Сумма</th><th>Статус</th><th>Дата</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_payments)): ?>
                                <tr><td colspan="5" style="text-align: center;">Нет платежей</td></tr>
                            <?php else: ?>
                                <?php foreach ($recent_payments as $p): ?>
                                <tr><td><?= $p['id'] ?></td><td><?= htmlspecialchars($p['name']) ?></td><td><?= number_format($p['amount_rub'], 0, '', ' ') ?> ₽</td><td><?= $p['status'] ?></td><td><?= date('d.m.Y', strtotime($p['created_at'])) ?></td></tr>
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