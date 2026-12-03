<?php
// Итерация 3: добавяне. ПРОМЯНА: проверката и полетата са изнесени в общи файлове.
require 'db.php';
require 'validation.php';

$elective = ['title' => '', 'description' => '', 'lecturer' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $elective = readElectiveForm($_POST);
    $errors = validateElective($elective);

    if (!$errors) {
        $stmt = $db->prepare('
            INSERT INTO electives (title, description, lecturer)
            VALUES (:title, :description, :lecturer)
        ');
        $stmt->execute([
            'title' => $elective['title'],
            'description' => $elective['description'] === '' ? null : $elective['description'],
            'lecturer' => $elective['lecturer'],
        ]);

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
        <?php require 'form-fields.php'; ?>
        <button type="submit">Добави</button>
        <a href="index.php">Отказ</a>
    </form>
</body>
</html>
