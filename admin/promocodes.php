<?php
session_start();
require_once '../config/db.php';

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

// Добавление промокода
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $code = strtoupper(trim($_POST['code']));
    $discount_type = $_POST['discount_type'];
    $discount_value = intval($_POST['discount_value']);
    $max_uses = intval($_POST['max_uses']);
    $expires_at = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
    
    $stmt = $pdo->prepare("INSERT INTO promocodes (code, discount_type, discount_value, max_uses, expires_at) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$code, $discount_type, $discount_value, $max_uses, $expires_at]);
    header('Location: promocodes.php');
    exit;
}

// Удаление промокода
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM promocodes WHERE id = ?")->execute([$_GET['delete']]);
    header('Location: promocodes.php');
    exit;
}

$promocodes = $pdo->query("SELECT * FROM promocodes ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Промокоды - Админ-панель</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 100%); min-height: 100vh; }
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
        .card { background: white; border-radius: 20px; padding: 25px; margin-bottom: 25px; }
        .card h2 { margin-bottom: 20px; font-size: 20px; }
        .form-group { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        input, select { padding: 10px 15px; border: 2px solid #e2e8f0; border-radius: 12px; font-family: inherit; }
        .btn { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 10px 20px; border-radius: 12px; text-decoration: none; border: none; cursor: pointer; }
        .btn-danger { background: linear-gradient(135deg, #ef476f, #c1121f); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; font-weight: 600; }
        .table-wrapper { overflow-x: auto; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="sidebar">
            <div class="sidebar-header"><h2><i class="fas fa-magic"></i> AI Card</h2><p>Админ-панель</p></div>
            <nav class="sidebar-nav">
                <a href="index.php"><i class="fas fa-tachometer-alt"></i><span>Обзор</span></a>
                <a href="users.php"><i class="fas fa-users"></i><span>Пользователи</span></a>
                <a href="payments.php"><i class="fas fa-credit-card"></i><span>Платежи</span></a>
                <a href="promocodes.php" class="active"><i class="fas fa-ticket-alt"></i><span>Промокоды</span></a>
            </nav>
            <div class="sidebar-footer">
                <a href="../dashboard.php"><i class="fas fa-arrow-left"></i><span>На сайт</span></a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i><span>Выйти</span></a>
            </div>
        </aside>
        
        <main class="main-content">
            <div class="top-bar">
                <h1><i class="fas fa-ticket-alt"></i> Управление промокодами</h1>
                <span style="background: #e2e8f0; padding: 8px 16px; border-radius: 40px;"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
            </div>
            
            <div class="card">
                <h2>➕ Добавить промокод</h2>
                <form method="POST" class="form-group">
                    <input type="text" name="code" placeholder="Код" required>
                    <select name="discount_type">
                        <option value="percent">% Процент</option>
                        <option value="fixed">₽ Фиксированная</option>
                    </select>
                    <input type="number" name="discount_value" placeholder="Скидка" required>
                    <input type="number" name="max_uses" placeholder="Макс. использований" value="1">
                    <input type="date" name="expires_at">
                    <button type="submit" name="add" class="btn">Добавить</button>
                </form>
            </div>
            
            <div class="card">
                <h2>📋 Список промокодов</h2>
                <div class="table-wrapper">
                    <table>
                        <thead><tr><th>Код</th><th>Тип</th><th>Скидка</th><th>Использовано</th><th>Действует до</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($promocodes as $p): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['code']) ?></strong></td>
                                <td><?= $p['discount_type'] == 'percent' ? '%' : '₽' ?></td>
                                <td><?= $p['discount_value'] ?></td>
                                <td><?= $p['used_count'] ?> / <?= $p['max_uses'] ?></td>
                                <td><?= $p['expires_at'] ? date('d.m.Y', strtotime($p['expires_at'])) : '∞' ?></td>
                                <td><a href="?delete=<?= $p['id'] ?>" class="btn btn-danger" onclick="return confirm('Удалить?')">Удалить</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>