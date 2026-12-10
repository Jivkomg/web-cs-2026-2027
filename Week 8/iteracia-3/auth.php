<?php
// НОВО: включва се във всяка страница, която изисква вход
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;   // без exit останалата част от страницата СЕ ИЗПЪЛНЯВА и се изпраща
}
