<?php
// Итерация 2: списък с дата на добавяне и линк към формата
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

    <!-- НОВО -->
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
                    <th scope="col">Добавена</th><!-- НОВО -->
                </tr>
            </thead>
            <tbody>
                <?php foreach ($electives as $elective): ?>
                    <tr>
                        <td><?= htmlspecialchars($elective['title']) ?></td>
                        <td><?= htmlspecialchars($elective['lecturer']) ?></td>
                        <td><?= htmlspecialchars($elective['description'] ?? '') ?></td>
                        <!-- НОВО: базата връща '2026-11-16 19:35:00'; strtotime го превръща в число, date го форматира -->
                        <td><?= date('d.m.Y H:i', strtotime($elective['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p>Общо: <?= count($electives) ?> дисциплини.</p>
    <?php endif; ?>
</body>
</html>
