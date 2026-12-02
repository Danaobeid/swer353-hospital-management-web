<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$sql = 'SELECT FullName, Role, DoctorID
        FROM users
        WHERE UserID = ? AND IsActive = 1';

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$currentUser = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$currentUser) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

$_SESSION['full_name'] = $currentUser['FullName'];
$_SESSION['role'] = $currentUser['Role'];
$_SESSION['doctor_id'] = $currentUser['DoctorID'];

function requireAdmin(): void
{
    if ($_SESSION['role'] !== 'Administrator') {
        http_response_code(403);
        exit('Access denied.');
    }
}