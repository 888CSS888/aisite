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

// Отправка сообщения
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $message = trim($_POST['message']);
    if (!empty($message)) {
        $stmt = $pdo->prepare("INSERT INTO support_messages (user_id, message, status) VALUES (?, ?, 'new')");
        $stmt->execute([$_SESSION['user_id'], $message]);
    }
    header('Location: support.php');
    exit;
}

// Получение истории сообщений
$stmt = $pdo->prepare("
    SELECT * FROM support_messages 
    WHERE user_id = ? 
    ORDER BY created_at ASC
");
$stmt->execute([$_SESSION['user_id']]);
$messages = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT name, balance_credits FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Чат поддержки - AI Card Generator</title>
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
        
        /* ===== CHAT CONTAINER ===== */
        .chat-container {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            display: flex;
            flex-direction: column;
            height: calc(100vh - 150px);
            min-height: 500px;
        }
        
        /* ===== CHAT HEADER ===== */
        .chat-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .chat-header i {
            font-size: 28px;
        }
        
        .chat-header h2 {
            font-size: 20px;
            margin: 0;
        }
        
        .chat-header p {
            font-size: 13px;
            opacity: 0.8;
            margin-top: 4px;
        }
        
        .status-badge {
            background: #06d6a0;
            color: white;
            padding: 4px 12px;
            border-radius: 40px;
            font-size: 12px;
            margin-left: auto;
        }
        
        /* ===== MESSAGES AREA ===== */
        .messages-area {
            flex: 1;
            overflow-y: auto;
            padding: 25px;
            background: #f8f9fa;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        /* ===== MESSAGE BUBBLES ===== */
        .message {
            display: flex;
            max-width: 80%;
            animation: fadeIn 0.3s ease;
        }
        
        .message.user {
            align-self: flex-end;
        }
        
        .message.support {
            align-self: flex-start;
        }
        
        .bubble {
            padding: 14px 20px;
            border-radius: 20px;
            position: relative;
            word-wrap: break-word;
        }
        
        .user .bubble {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-bottom-right-radius: 4px;
        }
        
        .support .bubble {
            background: white;
            color: #333;
            border-bottom-left-radius: 4px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .admin-reply {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid rgba(255,255,255,0.2);
            font-size: 13px;
        }
        
        .admin-reply strong {
            font-size: 11px;
            opacity: 0.8;
        }
        
        .time {
            font-size: 10px;
            margin-top: 6px;
            opacity: 0.6;
        }
        
        /* ===== INPUT AREA ===== */
        .input-area {
            padding: 20px 25px;
            background: white;
            border-top: 1px solid #eee;
            display: flex;
            gap: 15px;
        }
        
        .input-area textarea {
            flex: 1;
            padding: 14px 18px;
            border: 2px solid #e9ecef;
            border-radius: 24px;
            resize: none;
            font-family: inherit;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .input-area textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        
        .input-area button {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 48px;
            width: 50px;
            height: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .input-area button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        
        /* ===== EMPTY STATE ===== */
        .empty-chat {
            text-align: center;
            padding: 60px;
            color: #999;
        }
        
        .empty-chat i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .info-text {
            text-align: center;
            margin-top: 15px;
            font-size: 13px;
            color: #666;
        }
        
        /* ===== ANIMATIONS ===== */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* ===== SCROLLBAR ===== */
        .messages-area::-webkit-scrollbar {
            width: 6px;
        }
        
        .messages-area::-webkit-scrollbar-track {
            background: #e9ecef;
            border-radius: 10px;
        }
        
        .messages-area::-webkit-scrollbar-thumb {
            background: #667eea;
            border-radius: 10px;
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
            
            .message {
                max-width: 95%;
            }
            
            .chat-container {
                height: calc(100vh - 200px);
            }
            
            .chat-header {
                flex-direction: column;
                text-align: center;
            }
            
            .status-badge {
                margin-left: 0;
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
            
            .chat-header {
                padding: 15px;
            }
            
            .messages-area {
                padding: 15px;
            }
            
            .input-area {
                padding: 15px;
            }
            
            .bubble {
                padding: 10px 14px;
                font-size: 14px;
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
                <a href="settings.php">
                    <i class="fas fa-cog"></i>
                    <span>Настройки</span>
                </a>
                <a href="support.php" class="active">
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
                <h1><i class="fas fa-headset"></i> Чат поддержки</h1>
                <div style="display: flex; align-items: center; gap: 15px;">
                    <span class="balance-badge">
                        <i class="fas fa-coins"></i> Баланс: <?= $user['balance_credits'] == -1 ? '∞' : $user['balance_credits'] ?>
                    </span>
                </div>
            </div>
            
            <div class="chat-container">
                <div class="chat-header">
                    <i class="fas fa-headset"></i>
                    <div>
                        <h2>Служба поддержки</h2>
                        <p>Отвечаем в рабочее время с 10:00 до 19:00 МСК</p>
                    </div>
                    <div class="status-badge">
                        <i class="fas fa-circle" style="font-size: 10px;"></i> Онлайн
                    </div>
                </div>
                
                <div class="messages-area" id="messagesArea">
                    <?php if (empty($messages)): ?>
                        <div class="empty-chat">
                            <i class="fas fa-comment-dots"></i>
                            <h3>Нет сообщений</h3>
                            <p>Напишите свой вопрос, и мы ответим в ближайшее время</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="message <?= $msg['is_admin_reply'] ? 'support' : 'user' ?>">
                                <div class="bubble">
                                    <?= nl2br(htmlspecialchars($msg['message'])) ?>
                                    <?php if ($msg['admin_reply']): ?>
                                        <div class="admin-reply">
                                            <strong><i class="fas fa-headset"></i> Ответ поддержки:</strong><br>
                                            <?= nl2br(htmlspecialchars($msg['admin_reply'])) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="time">
                                        <i class="far fa-clock"></i> <?= date('d.m.Y H:i', strtotime($msg['created_at'])) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <form method="POST" class="input-area">
                    <textarea name="message" rows="1" placeholder="Напишите ваш вопрос..." required></textarea>
                    <button type="submit">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            </div>
            
            <div class="info-text">
                <i class="fas fa-clock"></i> Время ответа: обычно 15-30 минут
            </div>
        </main>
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
        
        // Автоскролл вниз
        const messagesArea = document.getElementById('messagesArea');
        if (messagesArea) {
            messagesArea.scrollTop = messagesArea.scrollHeight;
        }
        
        // Автообновление каждые 10 секунд
        let autoRefreshInterval = setInterval(() => {
            location.reload();
        }, 10000);
        
        // Останавливаем автообновление при фокусе на textarea (чтобы не терять вводимый текст)
        const textarea = document.querySelector('textarea[name="message"]');
        if (textarea) {
            textarea.addEventListener('focus', function() {
                clearInterval(autoRefreshInterval);
            });
            
            textarea.addEventListener('blur', function() {
                autoRefreshInterval = setInterval(() => {
                    location.reload();
                }, 10000);
            });
            
            // Авто-расширение textarea
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 100) + 'px';
            });
        }
    </script>
</body>
</html>