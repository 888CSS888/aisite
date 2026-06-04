<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once 'config/db.php';
require_once 'includes/check_auth.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

// Добавляем колонки если нет
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS api_key VARCHAR(255) NULL");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS referral_code VARCHAR(50) UNIQUE NULL");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS referral_balance INT DEFAULT 0");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS notifications_enabled TINYINT DEFAULT 1");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL");
} catch (PDOException $e) {}

// Получаем данные пользователя
$stmt = $pdo->prepare("
    SELECT id, name, email, phone, balance_credits, 
           referral_code, referral_balance, subscription_status,
           api_key, notifications_enabled
    FROM users WHERE id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Генерация API-ключа
if (empty($user['api_key'])) {
    $api_key = bin2hex(random_bytes(32));
    $pdo->prepare("UPDATE users SET api_key = ? WHERE id = ?")->execute([$api_key, $_SESSION['user_id']]);
    $user['api_key'] = $api_key;
}

// Генерация реферального кода
if (empty($user['referral_code'])) {
    $ref_code = bin2hex(random_bytes(8));
    $pdo->prepare("UPDATE users SET referral_code = ? WHERE id = ?")->execute([$ref_code, $_SESSION['user_id']]);
    $user['referral_code'] = $ref_code;
}

// Обновление профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    if (empty($name)) {
        $error = 'Имя не может быть пустым';
    } else {
        $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?")->execute([$name, $phone, $_SESSION['user_id']]);
        $_SESSION['user_name'] = $name;
        $message = 'Профиль обновлён';
        $user['name'] = $name;
        $user['phone'] = $phone;
    }
}

// Смена пароля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old = $_POST['old_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $current = $stmt->fetch();
    
    if (!password_verify($old, $current['password_hash'])) {
        $error = 'Неверный текущий пароль';
    } elseif (strlen($new) < 8) {
        $error = 'Новый пароль должен быть не менее 8 символов';
    } elseif ($new !== $confirm) {
        $error = 'Пароли не совпадают';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $_SESSION['user_id']]);
        $message = 'Пароль изменён';
    }
}

// Конвертация реферальных бонусов
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['convert_referral'])) {
    $bonus = $user['referral_balance'];
    if ($bonus > 0) {
        $pdo->prepare("UPDATE users SET balance_credits = balance_credits + ?, referral_balance = 0 WHERE id = ?")
            ->execute([$bonus, $_SESSION['user_id']]);
        $message = "Конвертировано $bonus бонусов в кредиты";
        $user['referral_balance'] = 0;
        $stmt = $pdo->prepare("SELECT balance_credits FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user['balance_credits'] = $stmt->fetch()['balance_credits'];
    } else {
        $error = 'Нет бонусов для конвертации';
    }
}

// Настройки уведомлений
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_notifications'])) {
    $notifications = isset($_POST['notifications']) ? 1 : 0;
    $pdo->prepare("UPDATE users SET notifications_enabled = ? WHERE id = ?")->execute([$notifications, $_SESSION['user_id']]);
    $user['notifications_enabled'] = $notifications;
    $message = 'Настройки уведомлений сохранены';
}

$referral_link = "http://" . $_SERVER['HTTP_HOST'] . "/register.php?ref=" . $user['referral_code'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Настройки - AI Card Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        /* ===== DASHBOARD LAYOUT ===== */
        .dashboard {
            display: flex;
            min-height: 100vh;
        }
        
        /* ===== SIDEBAR ===== */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            overflow-y: auto;
            transition: transform 0.3s ease;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 30px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header h2 {
            font-size: 24px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .sidebar-header p {
            font-size: 12px;
            margin-top: 8px;
            opacity: 0.7;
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
        
        /* ===== БУРГЕР-КНОПКА ===== */
        .mobile-menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1100;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            cursor: pointer;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 5px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transition: all 0.3s ease;
        }
        
        .mobile-menu-toggle span {
            display: block;
            width: 22px;
            height: 2px;
            background: white;
            border-radius: 2px;
            transition: all 0.3s ease;
        }
        
        .mobile-menu-toggle.open span:nth-child(1) {
            transform: translateY(7px) rotate(45deg);
        }
        
        .mobile-menu-toggle.open span:nth-child(2) {
            opacity: 0;
            transform: scaleX(0);
        }
        
        .mobile-menu-toggle.open span:nth-child(3) {
            transform: translateY(-7px) rotate(-45deg);
        }
        
        /* ===== ОВЕРЛЕЙ ===== */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }
        
        .sidebar-overlay.open {
            display: block;
        }
        
        /* ===== MAIN CONTENT ===== */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
            transition: margin-left 0.3s ease;
        }
        
        /* ===== TOP BAR ===== */
        .top-bar {
            background: white;
            border-radius: 20px;
            padding: 20px 30px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .top-bar h1 {
            font-size: 28px;
            font-weight: 600;
        }
        
        .balance-badge {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 8px 20px;
            border-radius: 40px;
            font-weight: 500;
        }
        
        /* ===== SETTINGS GRID ===== */
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 25px;
        }
        
        .settings-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        
        .settings-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .card-header i {
            font-size: 24px;
            color: #667eea;
        }
        
        .card-header h2 {
            font-size: 20px;
            color: #1a1a2e;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            font-family: inherit;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        
        .btn {
            padding: 12px 24px;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            font-family: inherit;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #06d6a0, #059669);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ef476f, #c1121f);
            color: white;
        }
        
        .api-key-box, .referral-box {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 12px;
            font-family: monospace;
            word-break: break-all;
            margin: 10px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .copy-btn {
            background: #6c757d;
            color: white;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            cursor: pointer;
            border: none;
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #06d6a0;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef476f;
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }
        
        /* ===== МОДАЛЬНОЕ ОКНО ===== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background: white;
            max-width: 450px;
            width: 90%;
            border-radius: 24px;
            padding: 30px;
            text-align: center;
        }
        
        /* ===== АДАПТИВ ===== */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 80px 20px 30px;
            }
            
            .mobile-menu-toggle {
                display: flex;
            }
            
            .top-bar h1 {
                font-size: 22px;
                margin-left: 50px;
            }
            
            .settings-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .top-bar {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .top-bar h1 {
                margin-left: 0;
                font-size: 20px;
            }
            
            .main-content {
                padding: 70px 15px 20px;
            }
            
            .card-header h2 {
                font-size: 18px;
            }
            
            .modal-content {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Бургер-кнопка для мобильных -->
    <button class="mobile-menu-toggle" id="mobileMenuToggle">
        <span></span>
        <span></span>
        <span></span>
    </button>
    
    <!-- Оверлей для закрытия меню -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <a href="index.php" style="text-decoration: none; display: block;">
                <div class="sidebar-header">
                    <h2><i class="fas fa-magic"></i> AI Card</h2>
                    <p style="color: rgba(255,255,255,0.7);">Генератор карточек товаров</p>
                </div>
            </a>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Дашборд</span>
                </a>
                <a href="history.php">
                    <i class="fas fa-history"></i>
                    <span>История</span>
                </a>
                <a href="payments.php">
                    <i class="fas fa-credit-card"></i>
                    <span>Платежи</span>
                </a>
                <a href="shop.php">
                    <i class="fas fa-store"></i>
                    <span>Магазин знаний</span>
                </a>
                <a href="settings.php" class="active">
                    <i class="fas fa-cog"></i>
                    <span>Настройки</span>
                </a>
                <a href="support.php">
                    <i class="fas fa-headset"></i>
                    <span>Поддержка</span>
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Выйти</span>
                </a>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="top-bar">
                <h1><i class="fas fa-cog"></i> Настройки аккаунта</h1>
                <div style="display: flex; align-items: center; gap: 15px;">
                    <span class="balance-badge">
                        <i class="fas fa-coins"></i> Баланс: <?= $user['balance_credits'] == -1 ? '∞' : $user['balance_credits'] ?>
                    </span>
                </div>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="settings-grid">
                <!-- Профиль -->
                <div class="settings-card">
                    <div class="card-header">
                        <i class="fas fa-user-circle"></i>
                        <h2>👤 Профиль</h2>
                    </div>
                    <form method="POST">
                        <div class="form-group">
                            <label>Имя</label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" class="form-control" value="<?= htmlspecialchars($_SESSION['user_email'] ?? '') ?>" disabled style="background: #f5f5f5;">
                        </div>
                        <div class="form-group">
                            <label>Телефон</label>
                            <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="+7 (999) 123-45-67">
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary"><i class="fas fa-save"></i> Сохранить</button>
                    </form>
                </div>
                
                <!-- Безопасность -->
                <div class="settings-card">
                    <div class="card-header">
                        <i class="fas fa-lock"></i>
                        <h2>🔒 Безопасность</h2>
                    </div>
                    <form method="POST">
                        <div class="form-group">
                            <label>Текущий пароль</label>
                            <input type="password" name="old_password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Новый пароль (мин. 8 символов)</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Подтверждение пароля</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        <button type="submit" name="change_password" class="btn btn-primary"><i class="fas fa-key"></i> Сменить пароль</button>
                    </form>
                </div>
                
                <!-- API-ключ -->
                <div class="settings-card">
                    <div class="card-header">
                        <i class="fas fa-code"></i>
                        <h2>🔑 API для разработчиков</h2>
                    </div>
                    <p style="margin-bottom: 10px;">Используйте этот ключ для доступа к API из ваших приложений.</p>
                    <div class="api-key-box">
                        <code><?= htmlspecialchars($user['api_key']) ?></code>
                        <button class="copy-btn" onclick="copyToClipboard('<?= htmlspecialchars($user['api_key']) ?>')"><i class="fas fa-copy"></i> Копировать</button>
                    </div>
                    <small>Пример: <code>curl -H "X-API-Key: KEY" https://ваш-сайт/api/generate</code></small>
                </div>
                
                <!-- Реферальная программа -->
                <div class="settings-card">
                    <div class="card-header">
                        <i class="fas fa-gift"></i>
                        <h2>🎁 Реферальная программа</h2>
                    </div>
                    <p>Приглашайте друзей — получайте <strong>10 кредитов</strong> за каждого!</p>
                    <div class="referral-box">
                        <code><?= htmlspecialchars($referral_link) ?></code>
                        <button class="copy-btn" onclick="copyToClipboard('<?= htmlspecialchars($referral_link) ?>')"><i class="fas fa-copy"></i> Копировать</button>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px; flex-wrap: wrap; gap: 10px;">
                        <span><i class="fas fa-coins"></i> Бонусов: <strong><?= $user['referral_balance'] ?? 0 ?></strong> кредитов</span>
                        <form method="POST" style="display: inline;">
                            <button type="submit" name="convert_referral" class="btn btn-success"><i class="fas fa-exchange-alt"></i> Конвертировать</button>
                        </form>
                    </div>
                </div>
                
                <!-- Уведомления -->
                <div class="settings-card">
                    <div class="card-header">
                        <i class="fas fa-bell"></i>
                        <h2>🔔 Уведомления</h2>
                    </div>
                    <form method="POST">
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="notifications" value="1" <?= ($user['notifications_enabled'] ?? 1) ? 'checked' : '' ?>>
                                <span>Получать уведомления на email о статусе генераций и акциях</span>
                            </label>
                        </div>
                        <button type="submit" name="update_notifications" class="btn btn-primary"><i class="fas fa-save"></i> Сохранить</button>
                    </form>
                </div>
                
                <!-- Опасная зона -->
                <div class="settings-card">
                    <div class="card-header">
                        <i class="fas fa-exclamation-triangle" style="color: #ef476f;"></i>
                        <h2 style="color: #ef476f;">⚠️ Опасная зона</h2>
                    </div>
                    <p style="margin-bottom: 15px;">Удаление аккаунта приведёт к безвозвратной потере всех данных:</p>
                    <ul style="margin-left: 20px; margin-bottom: 20px; color: #666;">
                        <li>📷 Все ваши генерации</li>
                        <li>💰 История платежей</li>
                        <li>🎁 Реферальные бонусы</li>
                        <li>🔑 API-ключ</li>
                    </ul>
                    
                    <button class="btn btn-danger" onclick="openDeleteModal()">
                        <i class="fas fa-trash"></i> Удалить аккаунт
                    </button>
                </div>
                <!-- Запрос возврата -->
                <div class="settings-card">
                    <div class="card-header">
                        <i class="fas fa-undo-alt" style="color: #f8961e;"></i>
                        <h2 style="color: #f8961e;">💰 Запросить возврат</h2>
                    </div>
                    <p>Если вы оплатили, но не использовали кредиты или передумали пользоваться сервисом — вы можете запросить возврат денежных средств.</p>
                    <p style="font-size: 13px; color: #64748b; margin: 10px 0;">Возврат производится за вычетом комиссии платёжного агрегатора (Robokassa) и стоимости уже использованных кредитов/скачанных товаров.</p>
                    
                    <div id="refundInfo" style="background: #f8fafc; padding: 15px; border-radius: 16px; margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>💰 Ваш баланс:</span>
                            <strong id="userBalance">0</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>💸 Комиссия Robokassa (~3.5%):</span>
                            <strong id="commissionAmount">0 ₽</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-top: 10px; border-top: 1px solid #e2e8f0;">
                            <span>💰 Примерная сумма к возврату:</span>
                            <strong id="refundAmountDisplay" style="font-size: 18px; color: #f8961e;">0 ₽</strong>
                        </div>
                    </div>
                    
                    <form id="refundForm">
                        <div class="form-group">
                            <label>Причина возврата</label>
                            <select id="refundReason" class="form-control" required>
                                <option value="">Выберите причину</option>
                                <option value="Не использовал кредиты">Не использовал кредиты</option>
                                <option value="Передумал пользоваться сервисом">Передумал пользоваться сервисом</option>
                                <option value="Не подошёл сервис">Не подошёл сервис</option>
                                <option value="Технические проблемы">Технические проблемы</option>
                                <option value="Другое">Другое</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Комментарий</label>
                            <textarea id="refundComment" class="form-control" rows="3" placeholder="Опишите ситуацию подробнее (необязательно)"></textarea>
                        </div>
                        
                        <div class="checkbox-group" style="margin: 15px 0;">
                            <input type="checkbox" id="refundAgree" required>
                            <label for="refundAgree">Я подтверждаю, что ознакомлен с условиями возврата и согласен на вычет комиссии</label>
                        </div>
                        
                        <button type="submit" class="btn" id="refundSubmitBtn" style="background: linear-gradient(135deg, #f8961e, #f3722c);">
                            📩 Отправить запрос на возврат
                        </button>
                    </form>
                    
                    <div id="refundMessage" style="margin-top: 15px;"></div>
                </div>

                <script>
                // Загружаем баланс и расчитываем сумму возврата
                async function loadRefundInfo() {
                    try {
                        const response = await fetch('get_balance.php');
                        const data = await response.json();
                        
                        document.getElementById('userBalance').textContent = data.balance_credits == -1 ? 'Безлимит' : data.balance_credits + ' кредитов';
                        
                        // Расчёт суммы возврата (примерно 100₽ за 10 кредитов)
                        if (data.balance_credits > 0 && data.balance_credits != -1) {
                            const estimatedAmount = Math.round(data.balance_credits * 10); // 10₽ за кредит
                            const commission = Math.round(estimatedAmount * 0.035);
                            const refundAmount = estimatedAmount - commission;
                            
                            document.getElementById('commissionAmount').textContent = commission + ' ₽';
                            document.getElementById('refundAmountDisplay').textContent = refundAmount + ' ₽';
                        } else if (data.balance_credits == -1) {
                            document.getElementById('commissionAmount').textContent = '—';
                            document.getElementById('refundAmountDisplay').textContent = 'По подписке — индивидуальный расчёт';
                        } else {
                            document.getElementById('commissionAmount').textContent = '0 ₽';
                            document.getElementById('refundAmountDisplay').textContent = '0 ₽';
                        }
                    } catch (error) {
                        console.error('Ошибка загрузки баланса:', error);
                    }
                }

                loadRefundInfo();

                // Отправка формы
                document.getElementById('refundForm').addEventListener('submit', async function(e) {
                    e.preventDefault();
                    
                    const reason = document.getElementById('refundReason').value;
                    const comment = document.getElementById('refundComment').value;
                    const agree = document.getElementById('refundAgree').checked;
                    const submitBtn = document.getElementById('refundSubmitBtn');
                    const messageDiv = document.getElementById('refundMessage');
                    
                    if (!reason) {
                        messageDiv.innerHTML = '<div class="alert alert-error">Выберите причину возврата</div>';
                        return;
                    }
                    
                    if (!agree) {
                        messageDiv.innerHTML = '<div class="alert alert-error">Подтвердите согласие с условиями возврата</div>';
                        return;
                    }
                    
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Отправка...';
                    messageDiv.innerHTML = '';
                    
                    try {
                        const response = await fetch('request_refund.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                reason: reason,
                                comment: comment
                            })
                        });
                        
                        const data = await response.json();
                        
                        if (data.success) {
                            messageDiv.innerHTML = '<div class="alert alert-success">✅ ' + data.message + '</div>';
                            document.getElementById('refundForm').reset();
                            loadRefundInfo();
                        } else {
                            messageDiv.innerHTML = '<div class="alert alert-error">❌ ' + data.message + '</div>';
                        }
                    } catch (error) {
                        messageDiv.innerHTML = '<div class="alert alert-error">❌ Ошибка отправки. Попробуйте позже.</div>';
                    } finally {
                        submitBtn.disabled = false;
                        submitBtn.textContent = '📩 Отправить запрос на возврат';
                    }
                });
                </script>
            </div>
        </main>
    </div>
    
    <!-- Модальное окно подтверждения -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #ef476f; margin-bottom: 20px;"></i>
            <h2 style="margin-bottom: 15px;">Удаление аккаунта</h2>
            <p style="margin-bottom: 10px;">Вы уверены, что хотите удалить аккаунт?</p>
            <p style="margin-bottom: 20px; color: #ef476f; font-weight: 500;">Это действие НЕОБРАТИМО!</p>
            
            <div style="background: #f8f9fa; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                <p style="margin-bottom: 10px;">Введите <strong style="color: #ef476f;">"УДАЛИТЬ"</strong> для подтверждения:</p>
                <input type="text" id="deleteConfirmInput" class="form-control" placeholder="Введите УДАЛИТЬ" style="text-align: center; font-weight: bold;">
            </div>
            
            <div style="display: flex; gap: 15px;">
                <button onclick="closeDeleteModal()" class="btn" style="flex: 1; background: #6c757d; color: white;">Отмена</button>
                <button onclick="confirmDelete()" class="btn btn-danger" style="flex: 1;" id="deleteConfirmBtn" disabled>Удалить навсегда</button>
            </div>
        </div>
    </div>
    
    <script>
        (function() {
            // Бургер-меню
            const toggleBtn = document.getElementById('mobileMenuToggle');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            function openMenu() {
                toggleBtn.classList.add('open');
                sidebar.classList.add('open');
                overlay.classList.add('open');
                document.body.style.overflow = 'hidden';
            }
            
            function closeMenu() {
                toggleBtn.classList.remove('open');
                sidebar.classList.remove('open');
                overlay.classList.remove('open');
                document.body.style.overflow = '';
            }
            
            if (toggleBtn) {
                toggleBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    if (sidebar.classList.contains('open')) {
                        closeMenu();
                    } else {
                        openMenu();
                    }
                });
            }
            
            if (overlay) {
                overlay.addEventListener('click', closeMenu);
            }
            
            // Закрывать меню при клике на ссылку в сайдбаре на мобильных
            const sidebarLinks = document.querySelectorAll('.sidebar-nav a');
            sidebarLinks.forEach(function(link) {
                link.addEventListener('click', function() {
                    if (window.innerWidth <= 768) {
                        closeMenu();
                    }
                });
            });
            
            // При изменении размера окна - закрыть меню, если стало десктопом
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    closeMenu();
                }
            });
        })();
        
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text);
            alert('Скопировано в буфер обмена');
        }
        
        // Модальное окно удаления
        const deleteModal = document.getElementById('deleteModal');
        const deleteInput = document.getElementById('deleteConfirmInput');
        const deleteBtn = document.getElementById('deleteConfirmBtn');
        
        function openDeleteModal() {
            deleteModal.style.display = 'flex';
            if (deleteInput) {
                deleteInput.value = '';
                if (deleteBtn) {
                    deleteBtn.disabled = true;
                    deleteBtn.style.opacity = '0.5';
                }
                deleteInput.focus();
            }
        }
        
        function closeDeleteModal() {
            deleteModal.style.display = 'none';
        }
        
        if (deleteInput) {
            deleteInput.addEventListener('input', function() {
                if (this.value.toUpperCase() === 'УДАЛИТЬ') {
                    if (deleteBtn) {
                        deleteBtn.disabled = false;
                        deleteBtn.style.opacity = '1';
                    }
                } else {
                    if (deleteBtn) {
                        deleteBtn.disabled = true;
                        deleteBtn.style.opacity = '0.5';
                    }
                }
            });
        }
        
        function confirmDelete() {
            if (deleteInput && deleteInput.value.toUpperCase() === 'УДАЛИТЬ') {
                window.location.href = 'delete_account.php';
            } else {
                alert('Введите слово "УДАЛИТЬ" для подтверждения');
            }
        }
        
        if (deleteModal) {
            deleteModal.addEventListener('click', function(e) {
                if (e.target === deleteModal) {
                    closeDeleteModal();
                }
            });
        }
        
        if (deleteInput) {
            deleteInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter' && deleteBtn && !deleteBtn.disabled) {
                    confirmDelete();
                }
            });
        }
    </script>
</body>
</html>