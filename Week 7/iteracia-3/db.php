<?php
// Връзка с базата. Включва се с require във всяка страница.

$host = 'localhost';
$dbName = 'university';
$user = 'root';
$password = '';   // в XAMPP по подразбиране е празна

try {
    $db = new PDO(
        "mysql:host=$host;dbname=$dbName;charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,        // при грешка: изключение
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,   // редовете са асоциативни масиви
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());   // подробностите остават в лога на сървъра
    http_response_code(500);
    exit('Базата данни не е достъпна. Опитайте по-късно.');
}
