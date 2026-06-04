<?php
require_once 'config/db.php';
echo "✅ Подключение к БД успешно!";
$tables = $pdo->query("SHOW TABLES")->fetchAll();
echo "<br>Таблицы: " . implode(', ', array_column($tables, 0));
?>
