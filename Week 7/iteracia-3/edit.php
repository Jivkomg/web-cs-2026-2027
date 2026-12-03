<?php
// НОВО: редактиране на дисциплина. edit.php?id=1
require 'db.php';
require 'validation.php';

// (int) превръща текста от адреса в цяло число: 'abc' → 0
$id = (int) ($_GET['id'] ?? 0);

// Първо: съществува ли такава дисциплина?
$stmt = $db->prepare('SELECT * FROM electives WHERE id = ?');
$stmt->execute([$id]);
$elective = $stmt->fetch();   // масив или false

if (!$elective) {
    http_response_code(404);
    exit('Няма такава дисциплина.');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $elective = readElectiveForm($_POST);
    $errors = validateElective($elective);   // същите правила като при добавяне

    if (!$errors) {
        $stmt = $db->prepare('
            UPDATE electives
            SET title = :title, description = :description, lecturer = :lecturer
            WHERE id = :id
        ');
        $stmt->execute([
            'title' => $elective['title'],
            'description' => $elective['description'] === '' ? null : $elective['description'],
            'lecturer' => $elective['lecturer'],
            'id' => $id,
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
    <title>Редактиране на дисциплина</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Редактиране на дисциплина</h1>

    <!-- Без action: формата се изпраща към същия адрес, заедно с ?id=… -->
    <form method="post">
        <?php require 'form-fields.php'; ?>
        <button type="submit">Запази</button>
        <a href="index.php">Отказ</a>
    </form>
</body>
</html>
