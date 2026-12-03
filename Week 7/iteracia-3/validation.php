<?php
// НОВО: общата проверка за add.php и edit.php. Правилата са на ЕДНО място.

// Връща почистените стойности от формата
function readElectiveForm(array $input): array
{
    return [
        'title' => trim($input['title'] ?? ''),
        'description' => trim($input['description'] ?? ''),
        'lecturer' => trim($input['lecturer'] ?? ''),
    ];
}

// Връща масив с грешки: ключ = име на полето, стойност = съобщение. Празен масив = всичко е наред.
function validateElective(array $elective): array
{
    $errors = [];

    if (mb_strlen($elective['title']) < 3 || mb_strlen($elective['title']) > 128) {
        $errors['title'] = 'Името трябва да е от 3 до 128 символа.';
    }
    if (mb_strlen($elective['lecturer']) < 3 || mb_strlen($elective['lecturer']) > 128) {
        $errors['lecturer'] = 'Името на преподавателя трябва да е от 3 до 128 символа.';
    }
    if (mb_strlen($elective['description']) > 1024) {
        $errors['description'] = 'Описанието може да е най-много 1024 символа.';
    }

    return $errors;
}
