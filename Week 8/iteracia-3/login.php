<?php
// Итерация 3: вход
session_start();   // най-горе, преди какъвто и да е HTML
require 'db.php';

// НОВО: влязъл потребител няма какво да прави тук
if (isset($_SESSION['user_id'])) {
    header('Location: home.php');
    exit;
}


$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // 1. Търсим САМО по имейл: хешът е различен всеки път, не може да е в WHERE
    $stmt = $db->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // 2. Проверяваме паролата в PHP
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);        // нов номер на сесията: срещу session fixation
        $_SESSION['user_id'] = $user['id']; // пазим id, не имейл и никога паролата

        header('Location: home.php');
        exit;
    }

    // Едно и също съобщение за грешен имейл и за грешна парола
    $error = 'Грешен имейл или парола.';
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Вход</h1>

    <?php if ($error !== ''): ?>
        <p class="error"><?= $error ?></p>
    <?php endif; ?>

    <form method="post">
        <div class="field">
            <label for="email">Имейл</label>
            <input id="email" name="email" type="email" autocomplete="email" required
                   value="<?= htmlspecialchars($email) ?>">
        </div>

        <div class="field">
            <label for="password">Парола</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>

        <button type="submit">Вход</button>
    </form>

    <p>Нямате профил? <a href="register.php">Регистрирайте се</a></p>
</body>
</html>
