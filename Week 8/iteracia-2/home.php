<?php
// Временна страница: истинската е в итерация 3.
session_start();
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <title>Начало</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Влязохте успешно</h1>
    <p>Вашият user_id е <?= (int) ($_SESSION['user_id'] ?? 0) ?>.</p>
</body>
</html>
