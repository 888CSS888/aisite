<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once 'config/db.php';
require_once 'includes/check_auth.php';

// Получаем данные пользователя
$stmt = $pdo->prepare("SELECT name, balance_credits FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Получаем историю генераций
$stmt = $pdo->prepare("
    SELECT id, original_image_path, result_image_path, prompt, credits_spent, status, created_at 
    FROM generations 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$generations = $stmt->fetchAll();

// Фильтр по дате
$filter_date = $_GET['filter_date'] ?? '';
if ($filter_date) {
    $stmt = $pdo->prepare("
        SELECT id, original_image_path, result_image_path, prompt, credits_spent, status, created_at 
        FROM generations 
        WHERE user_id = ? AND DATE(created_at) = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $filter_date]);
    $generations = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>История генераций - AI Card Generator</title>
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
            background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 100%);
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
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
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
            background: linear-gradient(135deg, #a855f7, #667eea);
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
        
        .balance-info {
            background: #f0f0f0;
            padding: 8px 16px;
            border-radius: 40px;
            font-weight: 500;
        }
        
        /* ===== FILTER BAR ===== */
        .filter-bar {
            background: white;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .filter-bar input {
            padding: 10px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-family: inherit;
        }
        
        .filter-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 10px 24px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 500;
        }
        
        .reset-link {
            color: #666;
            text-decoration: none;
        }
        
        .export-btn {
            background: linear-gradient(135deg, #28a745, #218838);
            color: white;
            padding: 10px 20px;
            border-radius: 12px;
            text-decoration: none;
            margin-left: auto;
        }
        
        /* ===== GENERATIONS GRID ===== */
        .generations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 24px;
        }
        
        .gen-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        
        .gen-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        
        .card-header {
            padding: 16px;
            background: #f8fafc;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e2e8f0;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .date {
            font-size: 13px;
            color: #64748b;
        }
        
        .credits {
            background: linear-gradient(135deg, #06d6a0, #059669);
            padding: 4px 12px;
            border-radius: 20px;
            color: white;
            font-size: 12px;
            font-weight: 600;
        }
        
        .images-preview {
            display: flex;
            padding: 20px;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .image-box {
            flex: 1;
            min-width: 120px;
            text-align: center;
        }
        
        .image-box img {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: 12px;
            background: #f1f5f9;
        }
        
        .image-box p {
            font-size: 12px;
            margin-top: 8px;
            color: #64748b;
        }
        
        .prompt {
            padding: 0 20px 15px;
            font-size: 13px;
            color: #475569;
            font-style: italic;
            border-top: 1px solid #e2e8f0;
            margin-top: 5px;
        }
        
        .card-actions {
            padding: 15px 20px 20px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            border-top: 1px solid #e2e8f0;
        }
        
        .btn {
            flex: 1;
            padding: 10px;
            border-radius: 40px;
            text-decoration: none;
            text-align: center;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
        }
        
        .btn-download {
            background: linear-gradient(135deg, #06d6a0, #059669);
            color: white;
        }
        
        .btn-regenerate {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .btn-delete {
            background: linear-gradient(135deg, #ef476f, #c1121f);
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 20px;
        }
        
        .empty-state i {
            font-size: 64px;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .empty-state a {
            color: #667eea;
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
            
            .generations-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-bar {
                flex-direction: column;
                align-items: stretch;
            }
            
            .export-btn {
                margin-left: 0;
                text-align: center;
            }
            
            .images-preview {
                flex-direction: column;
            }
            
            .card-actions {
                flex-direction: column;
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
                <a href="history.php" class="active">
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
                <h1><i class="fas fa-history"></i> История генераций</h1>
                <div style="display: flex; align-items: center; gap: 15px;">
                    <span class="balance-info">
                        <i class="fas fa-coins"></i> Баланс: <?= $user['balance_credits'] == -1 ? '∞' : $user['balance_credits'] ?>
                    </span>
                </div>
            </div>
            
            <!-- Filter Bar -->
            <div class="filter-bar">
                <i class="fas fa-calendar-alt"></i>
                <input type="date" id="dateFilter" value="<?= htmlspecialchars($filter_date) ?>">
                <button onclick="applyFilter()" class="filter-btn"><i class="fas fa-search"></i> Применить</button>
                <?php if ($filter_date): ?>
                    <a href="history.php" class="reset-link">Сбросить</a>
                <?php endif; ?>
                <a href="export_history.php?type=generations" class="export-btn">
                    <i class="fas fa-download"></i> Экспорт CSV
                </a>
            </div>
            
            <!-- Generations Grid -->
            <?php if (empty($generations)): ?>
                <div class="empty-state">
                    <i class="fas fa-images"></i>
                    <h3>У вас пока нет генераций</h3>
                    <p>Создайте первую карточку товара на <a href="dashboard.php">дашборде</a></p>
                </div>
            <?php else: ?>
                <div class="generations-grid">
                    <?php foreach ($generations as $gen): ?>
                        <div class="gen-card">
                            <div class="card-header">
                                <span class="date"><i class="far fa-calendar-alt"></i> <?= date('d.m.Y H:i', strtotime($gen['created_at'])) ?></span>
                                <span class="credits"><i class="fas fa-bolt"></i> <?= $gen['credits_spent'] ?> кредит</span>
                            </div>
                            <div class="images-preview">
                                <div class="image-box">
                                    <img src="<?= htmlspecialchars($gen['original_image_path']) ?>" alt="До">
                                    <p>📸 До</p>
                                </div>
                                <div class="image-box">
                                    <img src="<?= htmlspecialchars($gen['result_image_path']) ?>" alt="После">
                                    <p>✨ После</p>
                                </div>
                            </div>
                            <?php if (!empty($gen['prompt'])): ?>
                                <div class="prompt">
                                    <i class="fas fa-quote-left"></i> <?= htmlspecialchars(mb_strimwidth($gen['prompt'], 0, 100, '...')) ?>
                                </div>
                            <?php endif; ?>
                            <div class="card-actions">
                                <a href="<?= htmlspecialchars($gen['result_image_path']) ?>" download class="btn btn-download">
                                    <i class="fas fa-download"></i> Скачать
                                </a>
                                <button onclick="regenerate(<?= $gen['id'] ?>)" class="btn btn-regenerate">
                                    <i class="fas fa-sync-alt"></i> Повтор
                                </button>
                                <button onclick="deleteGeneration(<?= $gen['id'] ?>)" class="btn btn-delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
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
        
        function applyFilter() {
            const date = document.getElementById('dateFilter').value;
            if (date) {
                window.location.href = 'history.php?filter_date=' + date;
            } else {
                window.location.href = 'history.php';
            }
        }
        
        function regenerate(id) {
            if (confirm('Повторить эту генерацию? Будет потрачен 1 кредит.')) {
                window.location.href = 'regenerate.php?id=' + id;
            }
        }
        
        function deleteGeneration(id) {
            if (confirm('Удалить эту генерацию?')) {
                fetch('delete_generation.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) location.reload();
                    else alert('Ошибка удаления');
                });
            }
        }
    </script>
</body>
</html>