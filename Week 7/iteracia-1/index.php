<?php
// Итерация 1: списък
require 'db.php';

$electives = $db->query('SELECT * FROM electives ORDER BY title')->fetchAll();
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Избираеми дисциплини</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Избираеми дисциплини</h1>

    <?php if (!$electives): ?>
        <p>Все още няма дисциплини.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th scope="col">Име</th>
                    <th scope="col">Преподавател</th>
                    <th scope="col">Описание</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($electives as $elective): ?>
                    <tr>
                        <td><?= htmlspecialchars($elective['title']) ?></td>
                        <td><?= htmlspecialchars($elective['lecturer']) ?></td>
                        <td><?= htmlspecialchars($elective['description'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- count() на масива, който вече имаме: не е нужна втора заявка -->
        <p>Общо: <?= count($electives) ?> дисциплини.</p>
    <?php endif; ?>
</body>
</html>
