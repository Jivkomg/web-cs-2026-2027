<?php
// Итерация 3: регистрация
session_start();   // НОВО
require 'db.php';

// НОВО: влязъл потребител няма какво да прави тук
if (isset($_SESSION['user_id'])) {
    header('Location: home.php');
    exit;
}


$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';                 // паролата НЕ се trim-ва
    $passwordRepeat = $_POST['password_repeat'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Невалиден имейл.';
    }
    if (mb_strlen($password) < 8) {
        $errors['password'] = 'Паролата трябва да е поне 8 символа.';
    }
    if ($password !== $passwordRepeat) {
        $errors['password_repeat'] = 'Паролите не съвпадат.';
    }

    if (!$errors) {
        try {
            $stmt = $db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
            $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);

            header('Location: login.php');
            exit;
        } catch (PDOException $e) {
            // 1062: нарушен UNIQUE. Не правим отделен SELECT: базата сама отказва повторен имейл.
            if ($e->errorInfo[1] === 1062) {
                $errors['email'] = 'Този имейл вече е регистриран.';
            } else {
                throw $e;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Регистрация</h1>

    <form method="post">
        <div class="field">
            <label for="email">Имейл</label>
            <input id="email" name="email" type="email" autocomplete="email" required
                   value="<?= htmlspecialchars($email) ?>">
            <?php if (isset($errors['email'])): ?>
                <p class="error"><?= $errors['email'] ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password">Парола (поне 8 символа)</label>
            <!-- Без value: паролата никога не се връща обратно в страницата -->
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            <?php if (isset($errors['password'])): ?>
                <p class="error"><?= $errors['password'] ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password-repeat">Повторете паролата</label>
            <input id="password-repeat" name="password_repeat" type="password" autocomplete="new-password" required>
            <?php if (isset($errors['password_repeat'])): ?>
                <p class="error"><?= $errors['password_repeat'] ?></p>
            <?php endif; ?>
        </div>

        <button type="submit">Регистрация</button>
    </form>

    <p>Имате профил? <a href="login.php">Влезте</a></p>
</body>
</html>
