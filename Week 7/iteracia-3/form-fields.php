<?php
// НОВО: полетата на формата, общи за add.php и edit.php.
// Очаква променливите $elective (стойностите) и $errors (грешките).
?>
<div class="field">
    <label for="title">Име</label>
    <input id="title" name="title" maxlength="128" required value="<?= htmlspecialchars($elective['title']) ?>">
    <?php if (isset($errors['title'])): ?>
        <p class="error"><?= $errors['title'] ?></p>
    <?php endif; ?>
</div>

<div class="field">
    <label for="lecturer">Преподавател</label>
    <input id="lecturer" name="lecturer" maxlength="128" required value="<?= htmlspecialchars($elective['lecturer']) ?>">
    <?php if (isset($errors['lecturer'])): ?>
        <p class="error"><?= $errors['lecturer'] ?></p>
    <?php endif; ?>
</div>

<div class="field">
    <label for="description">Описание (по желание)</label>
    <textarea id="description" name="description" rows="4" maxlength="1024"><?= htmlspecialchars($elective['description'] ?? '') ?></textarea>
    <?php if (isset($errors['description'])): ?>
        <p class="error"><?= $errors['description'] ?></p>
    <?php endif; ?>
</div>
