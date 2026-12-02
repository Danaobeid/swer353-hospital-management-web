<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

session_start();
$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;