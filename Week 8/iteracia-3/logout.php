<?php
// НОВО: изход. Приема само POST.
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Изходът става само с POST.');
}

$_SESSION = [];       // изчистваме данните
session_destroy();    // унищожаваме сесията на сървъра

header('Location: login.php');
exit;
