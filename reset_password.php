<?php
require_once __DIR__ . '/auth.php';
requireAdmin();

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$userId || $userId < 1) {
    http_response_code(400);
    exit('Invalid user ID.');
}

$stmt = mysqli_prepare($conn, 'SELECT Username FROM users WHERE UserID = ?');
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user) {
    http_response_code(404);
    exit('User not found.');
}

if (!isset($_SESSION['reset_password_token'])) {
    $_SESSION['reset_password_token'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['reset_password_token'], $token)) {
        http_response_code(403);
        exit('Please reload the page and try again.');
    }

    if (!is_string($password) || $password === '') {
        $error = 'Enter a new password.';
    } elseif ($password !== $confirmation) {
        $error = 'The passwords do not match.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare($conn, 'UPDATE users SET PasswordHash = ? WHERE UserID = ?');
        mysqli_stmt_bind_param($stmt, 'si', $hash, $userId);
        mysqli_stmt_execute($stmt);
        $updated = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($updated === 1) {
            unset($_SESSION['reset_password_token']);
            $_SESSION['user_notice'] = 'Password updated for ' . $user['Username'] . '.';
            header('Location: users.php');
            exit;
        }

        $error = 'The account could not be updated.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset password</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require __DIR__ . '/nav.php'; ?>
    <main>
        <h1>Reset password</h1>
        <p>Account: <strong><?= htmlspecialchars($user['Username']) ?></strong></p>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="token"
                   value="<?= htmlspecialchars($_SESSION['reset_password_token']) ?>">

            <p>
                <label for="password">New password</label><br>
                <input id="password" name="password" type="password"
                       autocomplete="new-password" required>
            </p>

            <p>
                <label for="confirmation">Confirm new password</label><br>
                <input id="confirmation" name="confirmation" type="password"
                       autocomplete="new-password" required>
            </p>

            <button type="submit">Save new password</button>
        </form>

        <p><a href="users.php">Back to users</a></p>
    </main>
</body>
</html>