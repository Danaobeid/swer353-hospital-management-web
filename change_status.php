<?php
require_once __DIR__ . '/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$token = $_POST['token'] ?? '';
if (!isset($_SESSION['create_user_token']) || !is_string($token)
    || !hash_equals($_SESSION['create_user_token'], $token)) {
    http_response_code(403);
    exit('Please reload the users page and try again.');
}

$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$status = $_POST['new_status'] ?? '';

if (!$userId || $userId < 1 || !in_array($status, ['0', '1'], true)) {
    http_response_code(400);
    exit('Invalid account or status.');
}

if ($userId === (int) $_SESSION['user_id']) {
    http_response_code(403);
    exit('You cannot change the status of your own account.');
}

$newStatus = (int) $status;
$sql = 'UPDATE users SET IsActive = ? WHERE UserID = ?';
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $newStatus, $userId);
mysqli_stmt_execute($stmt);
$changed = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

$_SESSION['user_notice'] = $changed === 1
    ? 'Account status updated.'
    : 'No account status was changed.';

header('Location: users.php');
exit;