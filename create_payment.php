<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Параметры Robokassa (ЗАМЕНИТЕ НА ВАШИ)
$ROBOKASSA_LOGIN = 'your_shop_login';      // Ваш логин в Robokassa
$ROBOKASSA_PASS1 = 'your_password_1';      // Password #1 из настроек магазина
$ROBOKASSA_PASS2 = 'your_password_2';      // Password #2

// Тарифы
$packages = [
    '50' => ['price' => 500, 'credits' => 50, 'type' => 'one_time', 'name' => '50 генераций'],
    '200' => ['price' => 1500, 'credits' => 200, 'type' => 'one_time', 'name' => '200 генераций'],
    'unlimited' => ['price' => 1900, 'credits' => -1, 'type' => 'subscription', 'name' => 'Безлимит на месяц']
];

$package = $_GET['package'] ?? '';
$amount = $_GET['amount'] ?? 0;

// Проверка валидности тарифа
if (!isset($packages[$package]) || $amount != $packages[$package]['price']) {
    die('❌ Неверный тариф');
}

$promocode_discount = 0;
$promocode_id = null;
$final_amount = $amount;
$applied_promocode = '';

// Проверка промокода (если передан)
if (!empty($_GET['promocode'])) {
    $code = trim($_GET['promocode']);
    $stmt = $pdo->prepare("
        SELECT * FROM promocodes 
        WHERE code = ? 
        AND is_active = 1 
        AND (expires_at IS NULL OR expires_at > NOW()) 
        AND (max_uses > used_count)
    ");
    $stmt->execute([$code]);
    $promo = $stmt->fetch();
    
    if ($promo) {
        $promocode_id = $promo['id'];
        $applied_promocode = $code;
        
        if ($promo['discount_type'] == 'percent') {
            $promocode_discount = $amount * $promo['discount_value'] / 100;
        } else {
            $promocode_discount = min($promo['discount_value'], $amount);
        }
        $final_amount = max(0, $amount - $promocode_discount);
        
        // Увеличиваем счётчик использований
        $pdo->prepare("UPDATE promocodes SET used_count = used_count + 1 WHERE id = ?")->execute([$promo['id']]);
    }
}

// Генерируем уникальный номер заказа
$inv_id = time() . '_' . $_SESSION['user_id'] . '_' . rand(100, 999);

// Сохраняем платеж в БД
$stmt = $pdo->prepare("
    INSERT INTO payments (
        user_id, amount_rub, robokassa_invoice_id, type, status, 
        credits_added, promocode_id, discount_amount
    ) VALUES (?, ?, ?, ?, 'pending', ?, ?, ?)
");
$stmt->execute([
    $_SESSION['user_id'],
    $final_amount,
    $inv_id,
    $packages[$package]['type'],
    $packages[$package]['credits'],
    $promocode_id,
    $promocode_discount
]);

$payment_id = $pdo->lastInsertId();

// Формируем подпись для Robokassa
$signature = md5("$ROBOKASSA_LOGIN:$final_amount:$inv_id:$ROBOKASSA_PASS1");

// Описание товара
$description = $packages[$package]['name'];
if ($promocode_discount > 0) {
    $description .= " (со скидкой " . ($promocode_discount > 0 ? $promocode_discount . "₽" : "") . ")";
}

// Robokassa URL (тестовый режим)
$robokassa_url = "https://auth.robokassa.ru/Merchant/Index.aspx";

// Если нужно тестирование без реальной оплаты
$test_mode = 1; // 1 - тестовый режим, 0 - боевой
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Оплата через Robokassa</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
        .payment-container { background: white; max-width: 500px; width: 100%; padding: 40px; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); text-align: center; }
        .amount { font-size: 48px; font-weight: bold; color: #667eea; margin: 20px 0; }
        .details { background: #f8f9fa; padding: 15px; border-radius: 12px; margin: 20px 0; text-align: left; }
        .details p { margin: 8px 0; }
        .btn-pay { background: #28a745; color: white; padding: 15px 40px; border: none; border-radius: 50px; font-size: 18px; font-weight: bold; cursor: pointer; transition: transform 0.2s; width: 100%; }
        .btn-pay:hover { transform: translateY(-2px); background: #218838; }
        .btn-cancel { background: #6c757d; color: white; padding: 12px 30px; border: none; border-radius: 50px; font-size: 14px; cursor: pointer; margin-top: 15px; width: 100%; }
        .test-badge { background: #ffc107; color: #333; padding: 5px 10px; border-radius: 20px; font-size: 12px; display: inline-block; margin-bottom: 15px; }
        .loader { display: none; margin: 20px 0; }
        .spinner { width: 40px; height: 40px; border: 4px solid #f3f3f3; border-top: 4px solid #667eea; border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="payment-container">
        <?php if ($test_mode): ?>
            <div class="test-badge">🧪 ТЕСТОВЫЙ РЕЖИМ</div>
        <?php endif; ?>
        
        <h1>💳 Оплата</h1>
        
        <div class="amount">
            <?= number_format($final_amount, 0, '', ' ') ?> ₽
        </div>
        
        <div class="details">
            <p><strong>📦 Тариф:</strong> <?= htmlspecialchars($packages[$package]['name']) ?></p>
            <p><strong>💰 Сумма:</strong> <?= number_format($amount, 0, '', ' ') ?> ₽</p>
            <?php if ($promocode_discount > 0): ?>
                <p><strong>🎫 Промокод:</strong> <?= htmlspecialchars($applied_promocode) ?></p>
                <p><strong>💸 Скидка:</strong> -<?= number_format($promocode_discount, 0, '', ' ') ?> ₽</p>
                <p><strong>✅ Итого к оплате:</strong> <?= number_format($final_amount, 0, '', ' ') ?> ₽</p>
            <?php endif; ?>
            <p><strong>🎁 Вы получите:</strong> 
                <?php if ($packages[$package]['credits'] == -1): ?>
                    ♾️ Безлимит на 30 дней
                <?php else: ?>
                    <?= $packages[$package]['credits'] ?> кредитов
                <?php endif; ?>
            </p>
        </div>
        
        <form method="POST" action="<?= $robokassa_url ?>" id="paymentForm">
            <input type="hidden" name="MerchantLogin" value="<?= $ROBOKASSA_LOGIN ?>">
            <input type="hidden" name="OutSum" value="<?= $final_amount ?>">
            <input type="hidden" name="InvId" value="<?= $inv_id ?>">
            <input type="hidden" name="SignatureValue" value="<?= $signature ?>">
            <input type="hidden" name="Description" value="<?= htmlspecialchars($description) ?>">
            <input type="hidden" name="Culture" value="ru">
            <input type="hidden" name="Encoding" value="utf-8">
            <?php if ($test_mode): ?>
                <input type="hidden" name="IsTest" value="1">
            <?php endif; ?>
            
            <button type="submit" class="btn-pay" id="payButton">
                💳 Оплатить <?= number_format($final_amount, 0, '', ' ') ?> ₽
            </button>
        </form>
        
        <button class="btn-cancel" onclick="window.location.href='payments.php'">
            ← Отмена
        </button>
        
        <div class="loader" id="loader">
            <div class="spinner"></div>
            <p style="margin-top: 10px;">Перенаправление на платёжный шлюз...</p>
        </div>
    </div>
    
    <script>
        document.getElementById('paymentForm').addEventListener('submit', function() {
            document.getElementById('payButton').style.display = 'none';
            document.getElementById('loader').style.display = 'block';
        });
    </script>
</body>
</html>