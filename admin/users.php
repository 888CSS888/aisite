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

// Смена статуса администратора
if (isset($_GET['toggle_admin'])) {
    $user_id = $_GET['toggle_admin'];
    $pdo->prepare("UPDATE users SET is_admin = NOT is_admin WHERE id = ?")->execute([$user_id]);
    header('Location: users.php');
    exit;
}

// Удаление пользователя
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
    header('Location: users.php');
    exit;
}

// Получение списка пользователей
$stmt = $pdo->query("
    SELECT id, email, name, balance_credits, subscription_status, created_at, is_admin 
    FROM users 
    ORDER BY created_at DESC
");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Пользователи - Админ-панель</title>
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
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-magic"></i> AI Card</h2>
                <p>Админ-панель</p>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php"><i class="fas fa-tachometer-alt"></i><span>Обзор</span></a>
                <a href="users.php" class="active"><i class="fas fa-users"></i><span>Пользователи</span></a>
                <a href="payments.php"><i class="fas fa-credit-card"></i><span>Платежи</span></a>
                <a href="promocodes.php"><i class="fas fa-ticket-alt"></i><span>Промокоды</span></a>
            </nav>
            <div class="sidebar-footer">
                <a href="../dashboard.php"><i class="fas fa-arrow-left"></i><span>На сайт</span></a>
                <a href="../logout.php" style="margin-top: 15px;"><i class="fas fa-sign-out-alt"></i><span>Выйти</span></a>
            </div>
        </aside>
        
        <main class="main-content">
            <div class="top-bar">
                <h1><i class="fas fa-users"></i> Управление пользователями</h1>
                <span style="background: #e2e8f0; padding: 8px 16px; border-radius: 40px;"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
            </div>
            
            <div class="card">
                <div class="table-wrapper">
                    <table>
                        <thead><tr><th>ID</th><th>Email</th><th>Имя</th><th>Баланс</th><th>Подписка</th><th>Дата</th><th>Админ</th><th>Действия</th></tr></thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= $user['id'] ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td><?= htmlspecialchars($user['name']) ?></td>
                                <td><?= $user['balance_credits'] == -1 ? '∞' : $user['balance_credits'] ?></td>
                                <td><?= $user['subscription_status'] ?></td>
                                <td><?= date('d.m.Y', strtotime($user['created_at'])) ?></td>
                                <td><?= $user['is_admin'] ? '✅' : '❌' ?></td>
                                <td>
                                    <a href="?toggle_admin=<?= $user['id'] ?>" class="btn" onclick="return confirmAdminToggle(<?= $user['is_admin'] ?>, '<?= htmlspecialchars($user['name']) ?>')">
                                        <?= $user['is_admin'] ? 'Убрать админа' : 'Сделать админом' ?>
                                    </a>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <a href="?delete=<?= $user['id'] ?>" class="btn btn-danger" onclick="return confirmDelete('<?= htmlspecialchars($user['name']) ?>')">Удалить</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    <script>
        function confirmAdminToggle(isAdmin, userName) {
            if (isAdmin) {
                return confirm('Вы уверены, что хотите удалить права администратора у пользователя "' + userName + '"?');
            } else {
                return confirm('Вы уверены, что хотите назначить пользователя "' + userName + '" администратором?');
            }
        }

        function confirmDelete(userName) {
            return confirm('ВНИМАНИЕ! Вы уверены, что хотите удалить пользователя "' + userName + '" ? Это действие необратимо.');
        }
</script>
</body>
</html>