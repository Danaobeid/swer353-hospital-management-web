<?php
require_once __DIR__ . '/auth.php';
requireAdmin();
$formError = '';

if (!isset($_SESSION['create_user_token'])) {
    $_SESSION['create_user_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    $doctorId = null;

    $allowedRoles = ['Administrator', 'Receptionist', 'Doctor'];

    if (!is_string($token) || !hash_equals($_SESSION['create_user_token'], $token)) {
        $formError = 'Please reload the page and try again.';
    } elseif ($username === '' || $fullName === '' || $password === '') {
        $formError = 'Please fill in all required fields.';
    } elseif (mb_strlen($username) > 50 || mb_strlen($fullName) > 120) {
        $formError = 'Username or full name is too long.';
    } elseif (!in_array($role, $allowedRoles, true)) {
        $formError = 'Please select a valid role.';
    } elseif ($role === 'Doctor') {
        $doctorId = filter_var($_POST['doctor_id'] ?? '', FILTER_VALIDATE_INT);

        if ($doctorId === false || $doctorId < 1) {
            $formError = 'Please select a doctor.';
        }
    }

    if ($formError === '') {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            if ($role === 'Doctor') {
                // Create the account only if the chosen doctor exists and is available.
                $insertSql = 'INSERT INTO users
                                  (Username, PasswordHash, FullName, Role, IsActive, DoctorID)
                              SELECT ?, ?, ?, ?, 1, d.DoctorID
                              FROM doctor AS d
                              WHERE d.DoctorID = ?
                                AND NOT EXISTS (
                                    SELECT 1 FROM users AS u
                                    WHERE u.DoctorID = d.DoctorID
                                )';

                $stmt = mysqli_prepare($conn, $insertSql);
                mysqli_stmt_bind_param(
                    $stmt, 'ssssi', $username, $passwordHash, $fullName, $role, $doctorId
                );
            } else {
                $insertSql = 'INSERT INTO users
                                  (Username, PasswordHash, FullName, Role, IsActive, DoctorID)
                              VALUES (?, ?, ?, ?, 1, NULL)';

                $stmt = mysqli_prepare($conn, $insertSql);
                mysqli_stmt_bind_param(
                    $stmt, 'ssss', $username, $passwordHash, $fullName, $role
                );
            }

            mysqli_stmt_execute($stmt);
            $created = mysqli_stmt_affected_rows($stmt) === 1;
            mysqli_stmt_close($stmt);

            if ($created) {
                $_SESSION['user_notice'] = 'Account created successfully.';
                header('Location: users.php');
                exit;
            }

            $formError = 'This doctor is no longer available.';
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() === 1062) {
                $formError = 'The username or doctor is already linked to an account.';
            } else {
                error_log($error->getMessage());
                $formError = 'Could not create the account.';
            }
        }
    }
}

$notice = $_SESSION['user_notice'] ?? '';
unset($_SESSION['user_notice']);
$sql = 'SELECT UserID, Username, FullName, Role, IsActive, DoctorID
        FROM users
        ORDER BY UserID';

$users = mysqli_query($conn, $sql);
$doctorsSql = 'SELECT d.DoctorID
               FROM doctor AS d
               WHERE NOT EXISTS (
                   SELECT 1
                   FROM users AS u
                   WHERE u.DoctorID = d.DoctorID
               )
               ORDER BY d.DoctorID';

$availableDoctors = mysqli_query($conn, $doctorsSql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Users</title>
    <link rel="stylesheet" href="style.css">
</head>


    <body>
    <?php require __DIR__ . '/nav.php'; ?>
    <main>
        <h1>Manage Users</h1>
        <?php if ($notice !== ''): ?>
    <p role="status"><?= htmlspecialchars($notice) ?></p>
<?php endif; ?>

<?php if ($formError !== ''): ?>
    <p role="alert"><?= htmlspecialchars($formError) ?></p>
<?php endif; ?>
        <table>
    <thead>
        <tr>
            <th scope="col">ID</th>
            <th scope="col">Username</th>
            <th scope="col">Full name</th>
            <th scope="col">Role</th>
            <th scope="col">Status</th>
            <th scope="col">Doctor ID</th>
            <th scope="col">Action</th>
        </tr>
    </thead>
    <tbody>
    <?php while ($user = mysqli_fetch_assoc($users)): ?>
        <tr>
            <td><?= (int) $user['UserID'] ?></td>
            <td><?= htmlspecialchars($user['Username']) ?></td>
            <td><?= htmlspecialchars($user['FullName']) ?></td>
            <td><?= htmlspecialchars($user['Role']) ?></td>
            <td><?= (int) $user['IsActive'] === 1 ? 'Active' : 'Inactive' ?></td>
            <td><?= $user['DoctorID'] === null ? '—' : (int) $user['DoctorID'] ?></td>
            <td>
                <?php if ((int) $user['UserID'] !== (int) $_SESSION['user_id']): ?>
                    <form method="post" action="change_status.php"
                          onsubmit="return confirm('Change this account status?');">
                        <input type="hidden" name="token"
                               value="<?= htmlspecialchars($_SESSION['create_user_token']) ?>">
                        <input type="hidden" name="user_id"
                               value="<?= (int) $user['UserID'] ?>">
                        <input type="hidden" name="new_status"
                               value="<?= (int) $user['IsActive'] === 1 ? 0 : 1 ?>">

                        <button type="submit">
                            <?= (int) $user['IsActive'] === 1 ? 'Deactivate' : 'Activate' ?>
                        </button>
                  </form>
<?php else: ?>
   <div>Current account</div>
<?php endif; ?>

<a href="reset_password.php?id=<?= (int) $user['UserID'] ?>">
    Reset password
</a>
            </td>
            </td>
        </tr>
    <?php endwhile; ?>
</tbody>
</table>
<h2>Create user</h2>

<form id="create-user-form" method="post">
    <p>
        <label for="new-username">Username</label><br>
        <input id="new-username" name="username" maxlength="50" required>
    </p>

    <p>
        <label for="full-name">Full name</label><br>
        <input id="full-name" name="full_name" maxlength="120" required>
    </p>

    <p>
        <label for="new-password">Password</label><br>
        <input id="new-password" name="password" type="password"
               autocomplete="new-password" required>
    </p>

    <p>
        <label for="new-role">Role</label><br>
        <select id="new-role" name="role" required>
            <option value="">Select a role</option>
            <option value="Administrator">Administrator</option>
            <option value="Receptionist">Receptionist</option>
            <option value="Doctor">Doctor</option>
        </select>
    </p>

    <p id="doctor-field" hidden>
        <label for="doctor-id">Link account to doctor</label><br>
        <select id="doctor-id" name="doctor_id" disabled>
            <option value="">Select a doctor</option>
            <?php while ($doctor = mysqli_fetch_assoc($availableDoctors)): ?>
                <option value="<?= (int) $doctor['DoctorID'] ?>">
                    Doctor #<?= (int) $doctor['DoctorID'] ?>
                </option>
            <?php endwhile; ?>
        </select>
    </p>
    <input type="hidden" name="token"
       value="<?= htmlspecialchars($_SESSION['create_user_token']) ?>">

<button type="submit">Create account</button>
</form>
        <a href="dashboard.php">Back to dashboard</a>
    </main>
    <script>
    const roleSelect = document.getElementById('new-role');
    const doctorField = document.getElementById('doctor-field');
    const doctorSelect = document.getElementById('doctor-id');

    function updateDoctorField() {
        const isDoctor = roleSelect.value === 'Doctor';

        doctorField.hidden = !isDoctor;
        doctorSelect.disabled = !isDoctor;
        doctorSelect.required = isDoctor;

        if (!isDoctor) {
            doctorSelect.value = '';
        }
    }

    roleSelect.addEventListener('change', updateDoctorField);
    updateDoctorField();
</script>
</body>
</html>