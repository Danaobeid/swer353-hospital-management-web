<?php
session_start();
require __DIR__ . '/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $sql = 'SELECT UserID, FullName, Role, DoctorID, PasswordHash
            FROM users
            WHERE Username = ? AND IsActive = 1';

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($user && password_verify($password, $user['PasswordHash'])) {
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['UserID'];
        $_SESSION['full_name'] = $user['FullName'];
        $_SESSION['role'] = $user['Role'];
        $_SESSION['doctor_id'] = $user['DoctorID'];

        header('Location: dashboard.php');
        exit;
    }

    $error = 'Login failed. Check your credentials or contact the administrator.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hospital Login</title>
    <?php require __DIR__ . '/theme-head.php'; ?>
    <style>
        .login-home-link {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            width: fit-content;
            margin-bottom: .65rem;
            padding: .4rem .75rem;
            border: 1px solid currentColor;
            border-radius: .65rem;
            color: inherit;
            font-weight: 700;
            text-decoration: none;
        }
        .login-home-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <main>
        <a class="login-home-link" href="index.php"><span aria-hidden="true">←</span> Hospital Home</a>
        <?php require __DIR__ . '/theme-toggle.php'; ?>
        <?php $screenHero = 'login'; require __DIR__ . '/screen-hero.php'; ?>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post">
            <p>
                <label for="username">Username</label><br>
                <input id="username" name="username" autocomplete="username" required>
            </p>
            <p>
                <label for="password">Password</label><br>
                <input id="password" name="password" type="password"
                       autocomplete="current-password" required>
            </p>
            <button type="submit">Log in</button>
        </form>
    </main>
</body>
</html>