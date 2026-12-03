<?php
// НОВО: изтриване на дисциплина. Приема само POST.
require 'db.php';

// GET трябва само да чете: отказваме всичко друго освен POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);   // Method Not Allowed
    exit('Изтриването става само с POST.');
}

$id = (int) ($_POST['id'] ?? 0);

$stmt = $db->prepare('DELETE FROM electives WHERE id = ?');
$stmt->execute([$id]);

if ($stmt->rowCount() === 0) {   // нищо не е изтрито: няма такъв id
    http_response_code(404);
    exit('Няма такава дисциплина.');
}

header('Location: index.php');
exit;
