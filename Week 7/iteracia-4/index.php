<?php
// Итерация 4: списък с търсене и изтриване
require 'db.php';

// НОВО: търсене по част от името или от преподавателя
$search = trim($_GET['search'] ?? '');

if ($search === '') {
    $electives = $db->query('SELECT * FROM electives ORDER BY title')->fetchAll();
} else {
    // % е „какъвто и да е текст". Слагаме ги в стойността, не в SQL-а.
    $stmt = $db->prepare('
        SELECT * FROM electives
        WHERE title LIKE :search OR lecturer LIKE :search
        ORDER BY title
    ');
    $stmt->execute(['search' => "%$search%"]);
    $electives = $stmt->fetchAll();
}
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

    <!-- НОВО: търсене. GET, защото само чете; търсеният текст остава в полето -->
    <form class="search" method="get" role="search">
        <label for="search">Търсене по име или преподавател</label>
        <input id="search" name="search" type="search" value="<?= htmlspecialchars($search) ?>">
        <button type="submit">Търси</button>
        <?php if ($search !== ''): ?>
            <a href="index.php">Изчисти</a>
        <?php endif; ?>
    </form>

    <?php if (!$electives): ?>
        <!-- ПРОМЯНА: различно съобщение при търсене -->
        <p><?= $search === '' ? 'Все още няма дисциплини.' : 'Няма намерени дисциплини.' ?></p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th scope="col">Име</th>
                    <th scope="col">Преподавател</th>
                    <th scope="col">Описание</th>
                    <th scope="col">Добавена</th>
                    <th scope="col">Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($electives as $elective): ?>
                    <tr>
                        <td><?= htmlspecialchars($elective['title']) ?></td>
                        <td><?= htmlspecialchars($elective['lecturer']) ?></td>
                        <td><?= htmlspecialchars($elective['description'] ?? '') ?></td>
                        <td><?= date('d.m.Y H:i', strtotime($elective['created_at'])) ?></td>
                        <td>
                            <a href="edit.php?id=<?= $elective['id'] ?>">Редактирай</a>
                            <!-- НОВО: изтриване с POST; браузърът пита преди изпращане -->
                            <form class="inline-form" method="post" action="delete.php"
                                  onsubmit="return confirm('Сигурни ли сте, че искате да изтриете дисциплината?')">
                                <input type="hidden" name="id" value="<?= $elective['id'] ?>">
                                <button type="submit">Изтрий</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p><?= $search === '' ? 'Общо' : 'Намерени' ?>: <?= count($electives) ?> дисциплини.</p>
    <?php endif; ?>
</body>
</html>
