<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    die('Unauthorized');
}

$type = $_GET['type'] ?? 'generations'; // generations или payments

if ($type == 'generations') {
    // Экспорт истории генераций
    $stmt = $pdo->prepare("
        SELECT 
            id,
            DATE(created_at) as date,
            original_image_path,
            result_image_path,
            prompt,
            credits_spent,
            status
        FROM generations 
        WHERE user_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $data = $stmt->fetchAll();
    
    $filename = "generations_" . date('Y-m-d') . ".csv";
    $headers = ['ID', 'Дата', 'Оригинал', 'Результат', 'Промпт', 'Потрачено кредитов', 'Статус'];
} else {
    // Экспорт истории платежей
    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            DATE(p.created_at) as date,
            p.amount_rub,
            p.type,
            p.status,
            p.credits_added,
            pc.code as promocode
        FROM payments p
        LEFT JOIN promocodes pc ON p.promocode_id = pc.id
        WHERE p.user_id = ? 
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $data = $stmt->fetchAll();
    
    $filename = "payments_" . date('Y-m-d') . ".csv";
    $headers = ['ID', 'Дата', 'Сумма (₽)', 'Тип', 'Статус', 'Кредитов', 'Промокод'];
}

// Устанавливаем заголовки для скачивания CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Создаём файл для вывода
$output = fopen('php://output', 'w');

// Добавляем BOM для корректного отображения кириллицы в Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Записываем заголовки
fputcsv($output, $headers);

// Записываем данные
foreach ($data as $row) {
    if ($type == 'generations') {
        fputcsv($output, [
            $row['id'],
            $row['date'],
            $row['original_image_path'],
            $row['result_image_path'],
            $row['prompt'],
            $row['credits_spent'],
            $row['status']
        ]);
    } else {
        fputcsv($output, [
            $row['id'],
            $row['date'],
            $row['amount_rub'],
            $row['type'],
            $row['status'],
            $row['credits_added'] == -1 ? 'Безлимит' : $row['credits_added'],
            $row['promocode'] ?? ''
        ]);
    }
}

fclose($output);
exit;