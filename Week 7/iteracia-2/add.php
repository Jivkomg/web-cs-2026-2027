<?php
// Итерация 2: добавяне на дисциплина
require 'db.php';

// Стойностите на полетата: празни при първо отваряне, въведените при грешка
$title = '';
$description = '';
$lecturer = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $lecturer = trim($_POST['lecturer'] ?? '');

    // Проверка на сървъра. mb_strlen брои символи, а не байтове (важно за кирилица).
    if (mb_strlen($title) < 3 || mb_strlen($title) > 128) {
        $errors['title'] = 'Името трябва да е от 3 до 128 символа.';
    }
    if (mb_strlen($lecturer) < 3 || mb_strlen($lecturer) > 128) {
        $errors['lecturer'] = 'Името на преподавателя трябва да е от 3 до 128 символа.';
    }
    if (mb_strlen($description) > 1024) {
        $errors['description'] = 'Описанието може да е най-много 1024 символа.';
    }

    if (!$errors) {
        // Prepared statement: стойностите отиват отделно от SQL кода.
        // created_at не го пишем: базата го попълва сама (DEFAULT CURRENT_TIMESTAMP).
        $stmt = $db->prepare('
            INSERT INTO electives (title, description, lecturer)
            VALUES (:title, :description, :lecturer)
        ');
        $stmt->execute([
            'title' => $title,
            'description' => $description === '' ? null : $description,   // празно описание → NULL
            'lecturer' => $lecturer,
        ]);

        // Post/Redirect/Get: F5 след това НЕ записва реда втори път
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Нова дисциплина</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Нова дисциплина</h1>

    <form method="post">
        <div class="field">
            <label for="title">Име</label>
            <input id="title" name="title" maxlength="128" required value="<?= htmlspecialchars($title) ?>">
            <?php if (isset($errors['title'])): ?>
                <p class="error"><?= $errors['title'] ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="lecturer">Преподавател</label>
            <input id="lecturer" name="lecturer" maxlength="128" required value="<?= htmlspecialchars($lecturer) ?>">
            <?php if (isset($errors['lecturer'])): ?>
                <p class="error"><?= $errors['lecturer'] ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="description">Описание (по желание)</label>
            <textarea id="description" name="description" rows="4" maxlength="1024"><?= htmlspecialchars($description) ?></textarea>
            <?php if (isset($errors['description'])): ?>
                <p class="error"><?= $errors['description'] ?></p>
            <?php endif; ?>
        </div>

        <button type="submit">Добави</button>
        <a href="index.php">Отказ</a>
    </form>
</body>
</html>
