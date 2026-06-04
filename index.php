<?php
session_start();
require_once 'config/db.php';

// Получаем количество пользователей
$users_count = 0;
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
if ($stmt) {
    $row = $stmt->fetch();
    $users_count = $row['count'] ?? 0;
}

// Получаем общее количество генераций
$generations_count = 0;
$stmt = $pdo->query("SELECT COUNT(*) as count FROM generations");
if ($stmt) {
    $row = $stmt->fetch();
    $generations_count = $row['count'] ?? 0;
}

// Получаем активную акцию
$promotion = null;
$stmt = $pdo->query("SELECT * FROM promotions WHERE is_active = 1 AND (start_date IS NULL OR start_date <= NOW()) AND (end_date IS NULL OR end_date >= NOW()) LIMIT 1");
if ($stmt) {
    $promotion = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Card Generator - Создавайте идеальные карточки товаров</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
        font-family: 'Inter', sans-serif;
        background: linear-gradient(135deg, #f8f9fc 0%, #f0f2f5 100%);
        color: #1a1a2e;
        line-height: 1.5;
    }

    /* ===== NAVBAR ===== */
    .navbar {
        background: rgba(255,255,255,0.95);
        backdrop-filter: blur(10px);
        padding: 1rem 5%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 1000;
        box-shadow: 0 2px 20px rgba(0,0,0,0.05);
    }

    .logo {
        font-size: 1.8rem;
        font-weight: 800;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
        white-space: nowrap;
    }

    .nav-links {
        display: flex;
        gap: 30px;
        align-items: center;
    }

    .nav-links a {
        text-decoration: none;
        color: #4a5568;
        font-weight: 500;
        transition: color 0.3s;
        white-space: nowrap;
    }

    .nav-links a:hover {
        color: #667eea;
    }

    .btn-outline {
        border: 2px solid #667eea;
        padding: 8px 24px;
        border-radius: 40px;
        color: #667eea !important;
        font-weight: 600;
        text-decoration: none;
        background: transparent;
        transition: all 0.3s;
    }

    .btn-outline:hover {
        background: #667eea10 !important;
    }

    .btn-primary {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white !important;
        padding: 8px 28px;
        border-radius: 40px;
        font-weight: 600;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(102,126,234,0.25);
        transition: all 0.3s;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(102,126,234,0.35);
    }

    /* ===== BURGER BUTTON ===== */
    .burger {
        display: none;
        flex-direction: column;
        justify-content: space-between;
        width: 28px;
        height: 20px;
        cursor: pointer;
        background: none;
        border: none;
        padding: 0;
        z-index: 1100;
    }

    .burger span {
        display: block;
        height: 3px;
        width: 100%;
        background: #667eea;
        border-radius: 3px;
        transition: all 0.35s ease;
        transform-origin: center;
    }

    .burger.open span:nth-child(1) {
        transform: translateY(8.5px) rotate(45deg);
    }

    .burger.open span:nth-child(2) {
        opacity: 0;
        transform: scaleX(0);
    }

    .burger.open span:nth-child(3) {
        transform: translateY(-8.5px) rotate(-45deg);
    }

    /* ===== MOBILE MENU OVERLAY ===== */
    .mobile-menu {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255,255,255,0.98);
        backdrop-filter: blur(16px);
        z-index: 999;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 24px;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.3s ease;
    }

    .mobile-menu.open {
        display: flex;
        opacity: 1;
        pointer-events: all;
    }

    .mobile-menu a {
        font-size: 1.4rem;
        font-weight: 600;
        color: #1a1a2e;
        text-decoration: none;
        transition: color 0.2s;
    }

    .mobile-menu a:hover {
        color: #667eea;
    }

    .mobile-menu .mobile-btn-outline {
        border: 2px solid #667eea;
        padding: 12px 36px;
        border-radius: 40px;
        color: #667eea;
        font-size: 1.1rem;
    }

    .mobile-menu .mobile-btn-primary {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 12px 36px;
        border-radius: 40px;
        font-size: 1.1rem;
        box-shadow: 0 6px 20px rgba(102,126,234,0.35);
    }

    /* ===== SECTIONS ===== */
    .section {
        padding: 100px 5%;
    }

    .hero {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 50px;
        padding-top: 100px;
        background: linear-gradient(135deg, #f0f4f8 0%, #e8edf3 100%);
    }

    .hero-content {
        flex: 1;
        min-width: 280px;
    }

    .hero-content h1 {
        font-size: 52px;
        font-weight: 800;
        line-height: 1.2;
        margin-bottom: 20px;
        background: linear-gradient(135deg, #2d3748 0%, #667eea 80%);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .hero-content p {
        font-size: 18px;
        color: #4a5568;
        margin-bottom: 30px;
        line-height: 1.6;
    }

    .stats-badge {
        display: flex;
        gap: 40px;
        margin-top: 30px;
        flex-wrap: wrap;
    }

    .stat-number {
        font-size: 28px;
        font-weight: 800;
        color: #667eea;
    }

    .hero-image {
        flex: 1;
        min-width: 280px;
        text-align: center;
    }

    .hero-image img {
        max-width: 100%;
        border-radius: 30px;
        box-shadow: 0 30px 40px -20px rgba(0,0,0,0.2);
    }

    .btn-large {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 16px 40px;
        border-radius: 50px;
        font-size: 18px;
        font-weight: 600;
        text-decoration: none;
        display: inline-block;
        transition: all 0.3s ease;
        box-shadow: 0 10px 25px rgba(102,126,234,0.3);
    }

    .btn-large:hover {
        transform: translateY(-3px);
        box-shadow: 0 20px 35px rgba(102,126,234,0.4);
    }

    /* ===== FEATURES ===== */
    .features {
        background: linear-gradient(135deg, #2d3748 0%, #1a202c 100%);
        text-align: center;
    }

    .features .section-title { color: white; }
    .features .section-subtitle { color: #a0aec0; }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 30px;
        max-width: 1200px;
        margin: 0 auto;
    }

    .feature-card {
        background: rgba(255,255,255,0.08);
        backdrop-filter: blur(10px);
        padding: 30px;
        border-radius: 24px;
        text-align: center;
        transition: all 0.3s ease;
        border: 1px solid rgba(255,255,255,0.1);
        color: white;
    }

    .feature-card:hover {
        transform: translateY(-8px);
        background: rgba(255,255,255,0.12);
        border-color: #667eea;
    }

    .feature-card h3 { color: white; }
    .feature-card p { color: #cbd5e1; }

    .feature-icon {
        width: 70px;
        height: 70px;
        background: rgba(102,126,234,0.2);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        font-size: 32px;
    }

    .section-title {
        font-size: 36px;
        font-weight: 700;
        margin-bottom: 20px;
    }

    .section-subtitle {
        color: #666;
        margin-bottom: 50px;
        font-size: 18px;
    }

    /* ===== TARIFFS ===== */
    .tariffs {
        background: #0f172a;
        padding: 80px 5%;
    }

    .tariffs .section-title { color: white; }
    .tariffs .section-subtitle { color: #94a3b8; }

    .tariffs-wrapper {
        overflow-x: auto;
        padding-bottom: 20px;
        -webkit-overflow-scrolling: touch;
        margin-top: 5px;
    }

    .tariffs-wrapper::-webkit-scrollbar { height: 8px; }
    .tariffs-wrapper::-webkit-scrollbar-track { background: #334155; border-radius: 10px; }
    .tariffs-wrapper::-webkit-scrollbar-thumb { background: #667eea; border-radius: 10px; }
    .tariffs-wrapper::-webkit-scrollbar-thumb:hover { background: #764ba2; }

    .tariffs-grid {
        display: flex;
        gap: 25px;
        min-width: min-content;
        justify-content: center;
        margin: 0 auto;
    }

    .tariff-card {
        min-width: 260px;
        background: #1e293b;
        border-radius: 24px;
        padding: 35px 25px;
        text-align: center;
        transition: all 0.3s ease;
        position: relative;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        border: 1px solid #334155;
    }

    .tariff-card:hover {
        transform: translateY(5px);
        box-shadow: 0 20px 35px rgba(0,0,0,0.3);
        border-color: #667eea;
    }

    .tariff-card h3 { color: white; font-size: 24px; margin-bottom: 10px; }
    .tariff-card p { color: #cbd5e1; margin: 8px 0; }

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
        padding: 5px 20px;
        border-radius: 40px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .tariff-price {
        font-size: 42px;
        font-weight: 800;
        background: linear-gradient(135deg, #a855f7, #667eea);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
        margin: 20px 0;
    }

    .tariff-price small { font-size: 14px; color: #64748b; }

    .tariff-btn {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 12px 30px;
        border-radius: 40px;
        text-decoration: none;
        display: inline-block;
        margin-top: 20px;
        font-weight: 600;
        transition: all 0.3s;
    }

    .tariff-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(102,126,234,0.3);
    }

    /* ===== SHOP SECTION ===== */
    .shop-section {
        background: linear-gradient(135deg, #f0f4ff 0%, #e8edf8 100%);
        text-align: center;
        padding: 80px 5%;
    }

    .shop-section .section-title {
        background: linear-gradient(135deg, #2d3748 0%, #667eea 80%);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .shop-section .section-subtitle { color: #64748b; }

    .shop-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 28px;
        max-width: 1100px;
        margin: 0 auto 40px;
    }

    .shop-card {
        background: white;
        border-radius: 24px;
        overflow: hidden;
        box-shadow: 0 5px 20px rgba(0,0,0,0.07);
        transition: all 0.3s ease;
        text-align: left;
    }

    .shop-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 15px 35px rgba(102,126,234,0.18);
    }

    .shop-card-icon {
        background: linear-gradient(135deg, #667eea, #764ba2);
        padding: 28px;
        text-align: center;
        font-size: 44px;
    }

    .shop-card-body { padding: 22px; }
    .shop-card-body h3 { font-size: 18px; margin-bottom: 8px; color: #1a1a2e; }
    .shop-card-body p { color: #64748b; font-size: 14px; line-height: 1.5; margin-bottom: 14px; }

    .shop-card-price {
        font-size: 26px;
        font-weight: 800;
        color: #667eea;
        margin-bottom: 14px;
    }

    .shop-btn {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 10px 18px;
        border-radius: 40px;
        text-decoration: none;
        display: inline-block;
        font-weight: 600;
        font-size: 14px;
        width: 100%;
        text-align: center;
        transition: all 0.3s;
    }

    .shop-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102,126,234,0.4);
    }

    .shop-all-link {
        display: inline-block;
        margin-top: 10px;
        color: #667eea;
        font-weight: 600;
        text-decoration: none;
        font-size: 16px;
        border-bottom: 2px solid transparent;
        transition: border-color 0.2s;
    }

    .shop-all-link:hover { border-color: #667eea; }

    /* ===== CTA & FOOTER ===== */
    .cta {
        background: linear-gradient(135deg, #1e293b, #0f172a);
        color: white;
        text-align: center;
        border-radius: 30px;
        margin: 50px auto;
        max-width: 1000px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }

    .footer {
        background: #1e293b;
        color: #94a3b8;
        text-align: center;
        padding: 50px 5%;
    }

    /* ===== RESPONSIVE ===== */

    /* Large tablets and small desktops */
    @media (max-width: 1024px) {
        .tariffs-grid { justify-content: flex-start; }
    }

    /* Tablets */
    @media (max-width: 768px) {
        /* Navbar */
        .nav-links { display: none; }
        .burger { display: flex; }

        /* Hero */
        .hero {
            flex-direction: column;
            align-items: flex-start;
            gap: 30px;
            padding-top: 90px !important;
        }
        .hero-content h1 { font-size: 32px; }
        .hero-content p { font-size: 16px; }
        .hero-image { width: 100%; min-width: unset; }
        .stats-badge { gap: 24px; }
        .stat-number { font-size: 22px; }

        /* Section padding */
        .section { padding: 60px 5%; }
        .section-title { font-size: 26px; }
        .section-subtitle { font-size: 16px; margin-bottom: 32px; }

        /* Features */
        .features-grid { grid-template-columns: 1fr 1fr; gap: 16px; }
        .feature-card { padding: 20px 16px; }

        /* Tariffs */
        .tariffs { padding: 60px 5%; }
        .tariffs-grid { gap: 16px; justify-content: flex-start; }
        .tariff-card { min-width: 240px; padding: 28px 20px; }

        /* Shop */
        .shop-section { padding: 60px 5%; }
        .shop-grid { grid-template-columns: 1fr; gap: 20px; }

        /* CTA */
        .cta { margin: 30px 5%; border-radius: 20px; }

        /* Footer */
        .footer { padding: 36px 5%; }

        /* Buttons */
        .btn-large { font-size: 16px; padding: 14px 28px; }
    }

    /* Mobile phones */
    @media (max-width: 480px) {
        .logo { font-size: 1.4rem; }
        .hero-content h1 { font-size: 26px; }
        .features-grid { grid-template-columns: 1fr; }
        .tariff-card { min-width: 220px; }
        .tariff-price { font-size: 34px; }
    }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="logo">✨ AI Card Generator</div>

        <!-- Desktop links -->
        <div class="nav-links">
            <a href="#home">Главная</a>
            <a href="#tariffs">Тарифы</a>
            <a href="#features">Возможности</a>
            <a href="#shop">Магазин знаний</a>
            <a href="offer.php">Договор-оферта</a>
            <a href="#contact">Контакты</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php" class="btn-primary">Личный кабинет</a>
            <?php else: ?>
                <a href="login.php" class="btn-outline">Вход</a>
                <a href="register.php" class="btn-primary">Регистрация</a>
            <?php endif; ?>
        </div>

        <!-- Burger button -->
        <button class="burger" id="burgerBtn" aria-label="Меню">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </nav>

    <!-- MOBILE MENU -->
    <div class="mobile-menu" id="mobileMenu">
        <a href="#home" class="mobile-link">Главная</a>
        <a href="#tariffs" class="mobile-link">Тарифы</a>
        <a href="#features" class="mobile-link">Возможности</a>
        <a href="#shop" class="mobile-link">🛒 Магазин знаний</a>
        <a href="#contact" class="mobile-link">Контакты</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="dashboard.php" class="mobile-btn-primary">Личный кабинет</a>
        <?php else: ?>
            <a href="login.php" class="mobile-btn-outline">Вход</a>
            <a href="register.php" class="mobile-btn-primary">Регистрация</a>
        <?php endif; ?>
    </div>

    <!-- HERO -->
    <section class="hero section" id="home">
        <div class="hero-content">
            <h1>Создавайте идеальные карточки товаров за 1 минуту</h1>
            <p>Искусственный интеллект улучшит ваши фото, уберёт фон и подготовит их для Ozon, Wildberries и Яндекс Маркета.</p>
            <a href="<?= isset($_SESSION['user_id']) ? 'dashboard.php' : 'register.php' ?>" class="btn-large">🚀 Начать бесплатно</a>
            <div class="stats-badge">
                <div class="stat-item">
                    <div class="stat-number"><?= number_format($users_count, 0, '', ' ') ?></div>
                    <div>пользователей</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?= number_format($generations_count, 0, '', ' ') ?></div>
                    <div>сгенерировано</div>
                </div>
            </div>
        </div>
        <div class="hero-image">
            <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 350'%3E%3Crect width='400' height='350' fill='%23667eea20' rx='20'/%3E%3Ctext x='200' y='170' text-anchor='middle' fill='%23667eea' font-size='20' font-weight='bold'%3E%E2%9C%A8 %D0%9F%D1%80%D0%B8%D0%BC%D0%B5%D1%80 %D0%BA%D0%B0%D1%80%D1%82%D0%BE%D1%87%D0%BA%D0%B8%3C/text%3E%3C/svg%3E" alt="Пример">
        </div>
    </section>

    <?php if ($promotion): ?>
    <div class="section" style="padding-top: 0; padding-bottom: 0;">
        <div class="promo-banner">
            <div style="font-size: 28px; font-weight: bold;">🎉 <?= htmlspecialchars($promotion['name']) ?> 🎉</div>
            <div style="font-size: 24px; margin: 15px 0;">Скидка <?= $promotion['discount_value'] ?><?= $promotion['discount_type'] == 'percent' ? '%' : '₽' ?> на все тарифы!</div>
        </div>
    </div>
    <?php endif; ?>

    <!-- FEATURES -->
    <section class="features section" id="features">
        <h2 class="section-title">Почему выбирают нас?</h2>
        <div class="features-grid">
            <div class="feature-card"><div class="feature-icon">⚡</div><h3>Быстро</h3><p>Генерация занимает менее 1 минуты</p></div>
            <div class="feature-card"><div class="feature-icon">🎯</div><h3>Точно под маркетплейсы</h3><p>Учитываем требования Ozon, WB, Яндекс</p></div>
            <div class="feature-card"><div class="feature-icon">💰</div><h3>Экономия до 90%</h3><p>Дешевле фотостудии в 10 раз</p></div>
            <div class="feature-card"><div class="feature-icon">🔄</div><h3>Пакеты и подписка</h3><p>Выбирайте удобный формат оплаты</p></div>
        </div>
    </section>

    <!-- TARIFFS -->
    <section class="tariffs section" id="tariffs">
        <h2 class="section-title">Выберите свой тариф</h2>
        <div class="tariffs-wrapper">
            <div class="tariffs-grid">
                <div class="tariff-card">
                    <h3>📦 Пробный</h3>
                    <div class="tariff-price">0 ₽</div>
                    <p>5 генераций</p>
                    <a href="register.php" class="tariff-btn">Попробовать</a>
                </div>
                <div class="tariff-card">
                    <h3>⚡ Старт</h3>
                    <div class="tariff-price">500 ₽</div>
                    <p>50 генераций</p>
                    <a href="register.php" class="tariff-btn">Выбрать</a>
                </div>
                <div class="tariff-card">
                    <h3>🚀 Про</h3>
                    <div class="tariff-price">1 500 ₽</div>
                    <p>200 генераций</p>
                    <a href="register.php" class="tariff-btn">Выбрать</a>
                </div>
                <div class="tariff-card">
                    <h3>👑 Безлимит</h3>
                    <div class="tariff-price">1 900 ₽<small>/мес</small></div>
                    <p>Безлимит генераций</p>
                    <a href="register.php" class="tariff-btn">Оформить</a>
                </div>
            </div>
        </div>
    </section>

    <!-- SHOP OF KNOWLEDGE -->
    <section class="shop-section" id="shop">
        <h2 class="section-title">🛒 Магазин знаний</h2>
        <p class="section-subtitle">Готовые инструкции и промпты для продавцов маркетплейсов</p>
        <div class="shop-grid">
            <div class="shop-card">
                <div class="shop-card-icon">📚</div>
                <div class="shop-card-body">
                    <h3>Гайд по внедрению AI</h3>
                    <p>Пошаговая инструкция по автоматизации создания карточек товаров с помощью AI.</p>
                    <div class="shop-card-price">990 ₽</div>
                    <a href="<?= isset($_SESSION['user_id']) ? 'shop.php' : 'register.php' ?>" class="shop-btn">Купить инструкцию</a>
                </div>
            </div>
            <div class="shop-card">
                <div class="shop-card-icon">🎯</div>
                <div class="shop-card-body">
                    <h3>Промпты для Ozon и WB</h3>
                    <p>Коллекция готовых промптов для создания продающих описаний под маркетплейсы.</p>
                    <div class="shop-card-price">490 ₽</div>
                    <a href="<?= isset($_SESSION['user_id']) ? 'shop.php' : 'register.php' ?>" class="shop-btn">Купить промпты</a>
                </div>
            </div>
            <div class="shop-card">
                <div class="shop-card-icon">🚀</div>
                <div class="shop-card-body">
                    <h3>Полный пакет знаний</h3>
                    <p>Все инструкции и промпты в одном пакете. Максимальная ценность по минимальной цене.</p>
                    <div class="shop-card-price">1 290 ₽</div>
                    <a href="<?= isset($_SESSION['user_id']) ? 'shop.php' : 'register.php' ?>" class="shop-btn">Купить пакет</a>
                </div>
            </div>
        </div>
        <a href="shop.php" class="shop-all-link">Смотреть все товары →</a>
    </section>

    <!-- CTA -->
    <div class="cta section" id="contact">
        <h2>Готовы увеличить продажи?</h2>
        <p style="margin: 20px 0;">Присоединяйтесь к <?= number_format($users_count, 0, '', ' ') ?> продавцам</p>
        <a href="<?= isset($_SESSION['user_id']) ? 'dashboard.php' : 'register.php' ?>" class="btn-large" style="background: white; color: #667eea;">Начать бесплатно →</a>
    </div>

    <footer class="footer">
        <p>© 2026 AI Card Generator. Создано для продавцов на маркетплейсах.</p>
    </footer>

    <script>
    (function () {
        var burgerBtn = document.getElementById('burgerBtn');
        var mobileMenu = document.getElementById('mobileMenu');

        function openMenu() {
            burgerBtn.classList.add('open');
            mobileMenu.classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeMenu() {
            burgerBtn.classList.remove('open');
            mobileMenu.classList.remove('open');
            document.body.style.overflow = '';
        }

        burgerBtn.addEventListener('click', function () {
            if (mobileMenu.classList.contains('open')) {
                closeMenu();
            } else {
                openMenu();
            }
        });

        // Close on any mobile link click
        var mobileLinks = mobileMenu.querySelectorAll('a');
        mobileLinks.forEach(function (link) {
            link.addEventListener('click', closeMenu);
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
            anchor.addEventListener('click', function (e) {
                var target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    e.preventDefault();
                    var offset = 70;
                    var top = target.getBoundingClientRect().top + window.pageYOffset - offset;
                    window.scrollTo({ top: top, behavior: 'smooth' });
                }
            });
        });
    })();
    </script>
</body>
</html>