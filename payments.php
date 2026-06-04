<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once 'config/db.php';
require_once 'includes/check_auth.php';

// Получаем информацию о пользователе
$stmt = $pdo->prepare("SELECT name, balance_credits, subscription_status FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Получаем историю платежей
$stmt = $pdo->prepare("
    SELECT p.*, pc.code as promocode_used 
    FROM payments p 
    LEFT JOIN promocodes pc ON p.promocode_id = pc.id 
    WHERE p.user_id = ? 
    ORDER BY p.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$payments = $stmt->fetchAll();

// Тарифы
$tariffs = [
    ['id' => '50', 'name' => 'Старт', 'price' => 500, 'credits' => 50, 'popular' => false, 'icon' => '⚡', 'color' => '#4361ee'],
    ['id' => '200', 'name' => 'Про', 'price' => 1500, 'credits' => 200, 'popular' => true, 'icon' => '🚀', 'color' => '#f8961e'],
    ['id' => 'unlimited', 'name' => 'Безлимит', 'price' => 1900, 'credits' => -1, 'popular' => false, 'icon' => '👑', 'color' => '#06d6a0', 'subscription' => true]
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Платежи и тарифы - AI Card Generator</title>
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
        
        /* ===== SUBSCRIPTION ALERT ===== */
        .subscription-alert {
            background: linear-gradient(135deg, #06d6a0, #059669);
            color: white;
            padding: 15px 20px;
            border-radius: 16px;
            margin-bottom: 25px;
        }
        
        /* ===== SECTION TITLE ===== */
        .section-title {
            font-size: 24px;
            margin-bottom: 25px;
            color: #1a1a2e;
        }
        
        /* ===== TARIFFS GRID ===== */
        .tariffs-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .tariff-card {
            background: white;
            border-radius: 24px;
            padding: 30px 25px;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 500px;
        }
        
        .tariff-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .tariff-card.popular {
            border: 2px solid #f8961e;
            transform: scale(1.02);
        }
        
        .popular-badge {
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, #f8961e, #f3722c);
            color: white;
            padding: 6px 20px;
            border-radius: 40px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .tariff-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }
        
        .tariff-name {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        .tariff-price {
            font-size: 42px;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin: 15px 0;
        }
        
        .tariff-price small {
            font-size: 14px;
            font-weight: normal;
            color: #666;
        }
        
        .tariff-features {
            text-align: left;
            margin: 25px 0;
            list-style: none;
            flex: 1;
        }
        
        .tariff-features li {
            padding: 10px 0;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .tariff-features li:last-child {
            border-bottom: none;
        }
        
        .tariff-features li i {
            color: #06d6a0;
            width: 20px;
        }
        
        .tariff-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 40px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: auto;
        }
        
        .tariff-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        
        /* ===== PROMO CARD ===== */
        .promo-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .promo-input-group {
            display: flex;
            gap: 15px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .promo-input {
            flex: 1;
            padding: 14px 20px;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            font-family: inherit;
        }
        
        .promo-btn {
            background: linear-gradient(135deg, #6c757d, #495057);
            color: white;
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
        }
        
        /* ===== PAYMENTS CARD ===== */
        .payments-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .payments-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .table-wrapper {
            overflow-x: auto;
        }
        
        .modern-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 500px;
        }
        
        .modern-table th {
            text-align: left;
            padding: 15px;
            background: #f8f9fa;
            font-weight: 600;
            color: #1a1a2e;
        }
        
        .modern-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .modern-table tr:hover {
            background: rgba(102,126,234,0.03);
        }
        
        .status-success {
            color: #06d6a0;
            font-weight: 600;
        }
        
        .status-pending {
            color: #f8961e;
            font-weight: 600;
        }
        
        .status-failed {
            color: #ef476f;
            font-weight: 600;
        }
        
        .receipt-link {
            color: #667eea;
            text-decoration: none;
        }
        
        .export-btn {
            background: linear-gradient(135deg, #28a745, #218838);
            color: white;
            padding: 10px 20px;
            border-radius: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px;
        }
        
        .empty-state i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 15px;
        }
        
        /* ===== АДАПТИВ ===== */
        @media (max-width: 1000px) {
            .tariffs-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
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
            
            .tariffs-grid {
                grid-template-columns: 1fr;
            }
            
            .tariff-card.popular {
                transform: scale(1);
            }
            
            .payments-header {
                flex-direction: column;
                align-items: flex-start;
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
            
            .tariff-price {
                font-size: 34px;
            }
            
            .promo-input-group {
                flex-direction: column;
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
                <a href="payments.php" class="active">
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
                <h1><i class="fas fa-credit-card"></i> Платежи и тарифы</h1>
                <div style="display: flex; align-items: center; gap: 15px;">
                    <span class="balance-badge">
                        <i class="fas fa-coins"></i> Баланс: <?= $user['balance_credits'] == -1 ? '∞' : $user['balance_credits'] ?>
                    </span>
                </div>
            </div>
            
            <?php if ($user['subscription_status'] == 'active'): ?>
                <div class="subscription-alert">
                    <i class="fas fa-crown"></i> У вас активна подписка! Вы можете генерировать карточки без ограничений.
                </div>
            <?php endif; ?>
            
            <!-- Тарифы -->
            <h2 class="section-title">Выберите тариф</h2>
            <div class="tariffs-grid">
                <?php foreach ($tariffs as $tariff): ?>
                    <div class="tariff-card <?= $tariff['popular'] ? 'popular' : '' ?>">
                        <?php if ($tariff['popular']): ?>
                            <div class="popular-badge">🔥 ПОПУЛЯРНЫЙ</div>
                        <?php endif; ?>
                        <div class="tariff-icon"><?= $tariff['icon'] ?></div>
                        <div class="tariff-name"><?= $tariff['name'] ?></div>
                        <div class="tariff-price">
                            <?= number_format($tariff['price'], 0, '', ' ') ?> ₽
                            <?php if (isset($tariff['subscription'])): ?>
                                <small>/мес</small>
                            <?php endif; ?>
                        </div>
                        <ul class="tariff-features">
                            <li><i class="fas fa-check-circle"></i> <?= $tariff['credits'] == -1 ? 'Безлимит генераций' : $tariff['credits'] . ' генераций' ?></li>
                            <li><i class="fas fa-check-circle"></i> AI улучшение качества</li>
                            <li><i class="fas fa-check-circle"></i> Удаление и замена фона</li>
                            <?php if ($tariff['credits'] == -1 || $tariff['credits'] >= 200): ?>
                                <li><i class="fas fa-check-circle"></i> Приоритетная обработка</li>
                            <?php endif; ?>
                        </ul>
                        <button class="tariff-btn" onclick="pay('<?= $tariff['id'] ?>', <?= $tariff['price'] ?>)">
                            <?= isset($tariff['subscription']) ? 'Оформить подписку' : 'Купить' ?>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Промокод -->
            <div class="promo-card">
                <h3><i class="fas fa-ticket-alt"></i> Есть промокод?</h3>
                <div class="promo-input-group">
                    <input type="text" id="promocode" class="promo-input" placeholder="Введите промокод">
                    <button id="applyPromoBtn" class="promo-btn">Применить</button>
                </div>
                <div id="promoMessage" style="margin-top: 12px; font-size: 14px;"></div>
            </div>
            
            <!-- История платежей -->
            <div class="payments-card">
                <div class="payments-header">
                    <h2 style="font-size: 20px;"><i class="fas fa-history"></i> История платежей</h2>
                    <a href="export_history.php?type=payments" class="export-btn">
                        <i class="fas fa-download"></i> Экспорт в CSV
                    </a>
                </div>
                
                <?php if (empty($payments)): ?>
                    <div class="empty-state">
                        <i class="fas fa-credit-card"></i>
                        <p>У вас пока нет платежей</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table class="modern-table">
                            <thead>
                                <tr><th>Дата</th><th>Сумма</th><th>Тип</th><th>Кредитов</th><th>Промокод</th><th>Статус</th><th>Чек</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $p): ?>
                                    <tr>
                                        <td><?= date('d.m.Y', strtotime($p['created_at'])) ?></td>
                                        <td><strong><?= number_format($p['amount_rub'], 0, '', ' ') ?> ₽</strong></td>
                                        <td><?= $p['type'] == 'subscription' ? 'Подписка' : 'Разовое' ?></td>
                                        <td><?= $p['credits_added'] == -1 ? 'Безлимит' : $p['credits_added'] ?></td>
                                        <td><?= htmlspecialchars($p['promocode_used'] ?? '—') ?></td>
                                        <td class="status-<?= $p['status'] ?>"><?= $p['status'] == 'success' ? '✅ Оплачено' : ($p['status'] == 'pending' ? '⏳ Ожидает' : '❌ Ошибка') ?></td>
                                        <td>
                                            <?php if ($p['status'] == 'success'): ?>
                                                <a href="download_receipt.php?id=<?= $p['id'] ?>" class="receipt-link">📄 Чек</a>
                                            <?php else: ?>—<?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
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
        
        let activePromocode = '';
        
        function pay(packageId, amount) {
            let url = 'create_payment.php?package=' + packageId + '&amount=' + amount;
            if (activePromocode) url += '&promocode=' + encodeURIComponent(activePromocode);
            window.location.href = url;
        }
        
        function applyPromocode() {
            const code = document.getElementById('promocode').value.trim();
            if (!code) return;
            
            fetch('check_promocode.php?code=' + encodeURIComponent(code))
                .then(r => r.json())
                .then(data => {
                    const msgDiv = document.getElementById('promoMessage');
                    if (data.valid) {
                        activePromocode = code;
                        msgDiv.innerHTML = '<span style="color: #06d6a0;">✅ Промокод применён! Скидка: ' + data.discount_text + '</span>';
                    } else {
                        msgDiv.innerHTML = '<span style="color: #ef476f;">❌ ' + data.error + '</span>';
                    }
                });
        }
        
        document.getElementById('applyPromoBtn').addEventListener('click', applyPromocode);
        document.getElementById('promocode').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') applyPromocode();
        });
    </script>
</body>
</html>