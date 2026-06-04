<?php
session_start();
require_once 'config/db.php';
require_once 'includes/check_auth.php';

// Получаем данные пользователя для баланса
$stmt = $pdo->prepare("SELECT balance_credits FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Получаем список товаров
$products = $pdo->query("
    SELECT * FROM products 
    WHERE is_active = 1 
    ORDER BY 
        CASE type WHEN 'guide' THEN 1 WHEN 'prompt' THEN 2 END,
        price
")->fetchAll();

// Группировка по типам
$guides = array_filter($products, fn($p) => $p['type'] == 'guide');
$prompts = array_filter($products, fn($p) => $p['type'] == 'prompt');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Магазин знаний - AI Card Generator</title>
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
        
        .balance-badge {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 8px 20px;
            border-radius: 40px;
            font-weight: 500;
        }
        
        /* ===== SECTION TITLE ===== */
        .section-title {
            font-size: 24px;
            margin: 30px 0 20px;
            color: #1a1a2e;
        }
        
        .section-title:first-of-type {
            margin-top: 0;
        }
        
        /* ===== PRODUCTS GRID ===== */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
        }
        
        .product-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        
        .product-icon {
            background: linear-gradient(135deg, #667eea, #764ba2);
            padding: 30px;
            text-align: center;
            font-size: 48px;
            color: white;
        }
        
        .product-info {
            padding: 25px;
        }
        
        .product-info h3 {
            margin-bottom: 10px;
            font-size: 20px;
            font-weight: 700;
        }
        
        .product-info p {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .product-price {
            font-size: 28px;
            font-weight: 800;
            color: #667eea;
            margin: 15px 0;
        }
        
        .btn-buy {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 12px 20px;
            border-radius: 40px;
            text-decoration: none;
            display: inline-block;
            width: 100%;
            text-align: center;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .btn-buy:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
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
            
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .section-title {
                font-size: 20px;
                margin: 20px 0 15px;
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
            
            .product-price {
                font-size: 24px;
            }
            
            .product-info {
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
                <a href="shop.php" class="active">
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
                <h1><i class="fas fa-store"></i> Магазин знаний</h1>
                <span class="balance-badge">
                    <i class="fas fa-coins"></i> Баланс: <?= $user['balance_credits'] == -1 ? '∞' : $user['balance_credits'] ?>
                </span>
            </div>
            
            <?php if (!empty($guides)): ?>
                <h2 class="section-title">📚 Инструкции по внедрению AI</h2>
                <div class="products-grid">
                    <?php foreach ($guides as $product): ?>
                    <div class="product-card">
                        <div class="product-icon"><i class="fas fa-book-open"></i></div>
                        <div class="product-info">
                            <h3><?= htmlspecialchars($product['name']) ?></h3>
                            <p><?= htmlspecialchars($product['description']) ?></p>
                            <div class="product-price"><?= number_format($product['price'], 0, '', ' ') ?> ₽</div>
                            <a href="buy_product.php?id=<?= $product['id'] ?>" class="btn-buy">Купить инструкцию</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($prompts)): ?>
                <h2 class="section-title">🎯 Готовые промпты</h2>
                <div class="products-grid">
                    <?php foreach ($prompts as $product): ?>
                    <div class="product-card">
                        <div class="product-icon"><i class="fas fa-magic"></i></div>
                        <div class="product-info">
                            <h3><?= htmlspecialchars($product['name']) ?></h3>
                            <p><?= htmlspecialchars($product['description']) ?></p>
                            <div class="product-price"><?= number_format($product['price'], 0, '', ' ') ?> ₽</div>
                            <a href="buy_product.php?id=<?= $product['id'] ?>" class="btn-buy">Купить промпты</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if (empty($guides) && empty($prompts)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>Товары временно отсутствуют</h3>
                    <p>Загляните позже — мы добавим новые инструкции и промпты</p>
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
    </script>
</body>
</html>