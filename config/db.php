<?php
// Единый файл конфигурации БД для всего проекта
$host = 'localhost';
$dbname = 'card_service';
$user = 'root';
$pass = '';  // В XAMPP пароль пустой

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage() . "<br>Проверьте: MySQL запущен? База данных создана?");
}
?>
