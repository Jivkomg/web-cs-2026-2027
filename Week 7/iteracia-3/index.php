<?php
// Итерация 3: списък с линк „Редактирай“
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

    <p><a href="add.php">Добави дисциплина</a></p>

    <?php if (!$electives): ?>
        <p>Все още няма дисциплини.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th scope="col">Име</th>
                    <th scope="col">Преподавател</th>
                    <th scope="col">Описание</th>
                    <th scope="col">Добавена</th>
                    <th scope="col">Действия</th><!-- НОВО -->
                </tr>
            </thead>
            <tbody>
                <?php foreach ($electives as $elective): ?>
                    <tr>
                        <td><?= htmlspecialchars($elective['title']) ?></td>
                        <td><?= htmlspecialchars($elective['lecturer']) ?></td>
                        <td><?= htmlspecialchars($elective['description'] ?? '') ?></td>
                        <td><?= date('d.m.Y H:i', strtotime($elective['created_at'])) ?></td>
                        <!-- НОВО -->
                        <td><a href="edit.php?id=<?= $elective['id'] ?>">Редактирай</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p>Общо: <?= count($electives) ?> дисциплини.</p>
    <?php endif; ?>
</body>
</html>
