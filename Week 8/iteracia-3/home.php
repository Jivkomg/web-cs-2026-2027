<?php
// НОВО: защитена начална страница
require 'auth.php';   // ако не е влязъл, оттук нататък не се стига
require 'db.php';

// Имейлът се взима от базата по id: ако потребителят го смени, тук винаги е актуален
$stmt = $db->prepare('SELECT email FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {   // потребителят е изтрит, докато е бил влязъл
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

// Брояч на посещенията за текущата сесия, започва от 1
$_SESSION['visits'] = ($_SESSION['visits'] ?? 0) + 1;
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Начало</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Здравейте, <?= htmlspecialchars($user['email']) ?>!</h1>
    <p>Това е посещение номер <?= $_SESSION['visits'] ?>.</p>

    <!-- Изходът променя състоянието, затова е POST, а не линк -->
    <form method="post" action="logout.php">
        <button type="submit">Изход</button>
    </form>
</body>
</html>
