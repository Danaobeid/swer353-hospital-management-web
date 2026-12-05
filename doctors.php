<?php
require_once __DIR__ . '/auth.php';

$role = $_SESSION['role'];
$isAdmin = $role === 'Administrator';

if (!in_array($role, ['Administrator', 'Receptionist'])) {
    http_response_code(403);
    exit('Access denied.');
}

if (empty($_SESSION['doctor_csrf'])) {
    $_SESSION['doctor_csrf'] = bin2hex(random_bytes(32));
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';

// Add, update and delete doctors
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$isAdmin) {
        http_response_code(403);
        exit('Access denied.');
    }

    if (!hash_equals($_SESSION['doctor_csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['DoctorID'] ?? '', FILTER_VALIDATE_INT);

    try {
        if ($action === 'delete') {

            if (!$id || $id < 1) {
                throw new InvalidArgumentException('Invalid doctor ID.');
            }

            $stmt = mysqli_prepare($conn,
                "DELETE FROM doctor WHERE DoctorID = ?");

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $message = mysqli_stmt_affected_rows($stmt) > 0
                ? "Doctor deleted successfully."
                : "Doctor not found.";

            mysqli_stmt_close($stmt);

        } elseif ($action === 'add' || $action === 'update') {

            $firstName = trim($_POST['FirstName'] ?? '');
            $lastName = trim($_POST['LastName'] ?? '');
            $specialization = trim($_POST['Specialization'] ?? '');
            $phone = trim($_POST['Phone'] ?? '');
            $email = trim($_POST['Email'] ?? '');
            $departmentID = filter_var(
                $_POST['DepartmentID'] ?? '',
                FILTER_VALIDATE_INT
            );

            if ($firstName === '' || $lastName === '' ||
                $specialization === '' || !$departmentID ||
                $departmentID < 1) {

                throw new InvalidArgumentException(
                    'Please fill in all required fields.'
                );
            }

            if (strlen($firstName) > 50 ||
                strlen($lastName) > 50 ||
                strlen($specialization) > 100 ||
                strlen($phone) > 25 ||
                strlen($email) > 120) {

                throw new InvalidArgumentException(
                    'One or more fields are too long.'
                );
            }

            if ($email !== '' &&
                !filter_var($email, FILTER_VALIDATE_EMAIL)) {

                throw new InvalidArgumentException(
                    'Invalid email address.'
                );
            }

            $email = $email === '' ? null : $email;
            $phone = $phone === '' ? null : $phone;

            if ($action === 'add') {

                $sql = "INSERT INTO doctor
                    (FirstName, LastName, Specialization,
                     Phone, Email, DepartmentID)
                    VALUES (?, ?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt, "sssssi",
                    $firstName, $lastName,
                    $specialization, $phone,
                    $email, $departmentID
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $message = "Doctor added successfully.";

            } else {

                if (!$id || $id < 1) {
                    throw new InvalidArgumentException(
                        'Invalid doctor ID.'
                    );
                }

                $sql = "UPDATE doctor SET
                    FirstName = ?,
                    LastName = ?,
                    Specialization = ?,
                    Phone = ?,
                    Email = ?,
                    DepartmentID = ?
                    WHERE DoctorID = ?";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt, "sssssii",
                    $firstName, $lastName,
                    $specialization, $phone,
                    $email, $departmentID, $id
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $message = "Update request completed.";
            }

        } else {
            throw new InvalidArgumentException('Invalid action.');
        }

    } catch (InvalidArgumentException $e) {

        $error = $e->getMessage();

    } catch (mysqli_sql_exception $e) {

        if ($e->getCode() === 1451) {
            $error = "Cannot delete a doctor linked to other records.";
        } elseif ($e->getCode() === 1062) {
            $error = "This email already exists.";
        } elseif ($e->getCode() === 1452) {
            $error = "Invalid department.";
        } else {
            error_log($e->getMessage());
            $error = "Database operation failed.";
        }
    }

    $_SESSION['doctor_message'] = $message;
    $_SESSION['doctor_error'] = $error;

    header('Location: doctors.php');
    exit;
}

$message = $_SESSION['doctor_message'] ?? '';
$error = $_SESSION['doctor_error'] ?? '';

unset($_SESSION['doctor_message'], $_SESSION['doctor_error']);

// Search doctors
$search = trim($_GET['search'] ?? '');
$keyword = '%' . $search . '%';

$sql = "SELECT d.*, dep.DepartmentName
        FROM doctor d
        JOIN department dep
        ON d.DepartmentID = dep.DepartmentID
        WHERE CAST(d.DoctorID AS CHAR) LIKE ?
        OR CONCAT(d.FirstName, ' ', d.LastName) LIKE ?
        ORDER BY d.DoctorID";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "ss", $keyword, $keyword);
mysqli_stmt_execute($stmt);

$doctors = mysqli_stmt_get_result($stmt);

// Get departments
$departments = [];

if ($isAdmin) {
    $result = mysqli_query($conn,
        "SELECT DepartmentID, DepartmentName
         FROM department ORDER BY DepartmentName");

    $departments = mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Get selected doctor for editing
$editDoctor = null;

if ($isAdmin && isset($_GET['edit'])) {

    $editID = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editID && $editID > 0) {

        $editStmt = mysqli_prepare($conn,
            "SELECT * FROM doctor WHERE DoctorID = ?");

        mysqli_stmt_bind_param($editStmt, "i", $editID);
        mysqli_stmt_execute($editStmt);

        $editDoctor = mysqli_fetch_assoc(
            mysqli_stmt_get_result($editStmt)
        );

        mysqli_stmt_close($editStmt);

        if (!$editDoctor) {
            $error = "Doctor not found.";
        }
    } else {
        $error = "Invalid doctor ID.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Doctors</title>

    <?php require __DIR__ . '/theme-head.php'; ?>
<link rel="stylesheet" href="hospital_services.css">
    <style>
        .table-container {
            overflow-x: auto;
        }

        .success-message {
            color: #176b36;
        }

        .error-message {
            color: #b42318;
        }

        .doctor-form {
            margin-bottom: 30px;
        }
        .doctor-form form {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 16px;
    align-items: center;
}

.doctor-form input,
.doctor-form select {
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
}

.doctor-form button {
    grid-column: 2;
    justify-self: start;
}

.doctor-form h2 {
    margin-top: 30px;
    margin-bottom: 20px;
}

@media (max-width: 700px) {
    .doctor-form form {
        grid-template-columns: 1fr;
    }

    .doctor-form button {
        grid-column: 1;
    }
}
    </style>
    <link rel="stylesheet" href="doctors-management.css">
    
</head>

<body>

<?php require __DIR__ . '/nav.php'; ?>

<main>
  <?php require __DIR__ . '/hospital_services_links.php'; ?>

<section class="staff-hero">

    <div class="staff-hero-content">

        <span class="staff-label">
            MEDICAL STAFF DIRECTORY
        </span>

        <h1>Doctors Management</h1>

        <p>
            Explore medical professionals,
            specializations and hospital departments.
        </p>

        <div class="staff-divider"></div>

    </div>

    <div class="staff-art" aria-hidden="true">

        <svg viewBox="0 0 240 220">

            <circle class="medical-orbit"
                    cx="120" cy="110" r="95"/>

            <circle class="medical-orbit-inner"
                    cx="120" cy="110" r="78"/>

            <g class="stethoscope-art">

                <path d="M65 45 V85
                         C65 140 135 140 135 85
                         V45"/>

                <rect x="58" y="35"
                      width="15" height="20" rx="5"/>

                <rect x="128" y="35"
                      width="15" height="20" rx="5"/>

                <path d="M100 126 V155
                         C100 200 175 200 175 155
                         V125"/>

                <circle cx="175" cy="110" r="16"/>

                <circle cx="175" cy="110" r="8"
                        class="medical-sensor"/>

            </g>

            <path class="staff-cross"
                  d="M185 35 H195 V45 H205 V55
                     H195 V65 H185 V55 H175 V45
                     H185 Z"/>

            <path class="staff-wave"
                  d="M15 160 H35 L45 145 L55 180
                     L65 160 H85"/>

        </svg>

    </div>

</section>

<div class="staff-summary">

    <article class="staff-stat">

        <svg viewBox="0 0 48 48" aria-hidden="true">
            <circle cx="24" cy="13" r="9"/>
            <path d="M8 44 V34
                     Q8 24 24 24
                     Q40 24 40 34 V44 Z"/>
            <path d="M24 29 V39 M19 34 H29"/>
        </svg>

        <div>
            <span>Matching Doctors</span>
            <strong><?= mysqli_num_rows($doctors) ?></strong>
        </div>

    </article>

    <?php if ($isAdmin): ?>

        <article class="staff-stat">

            <svg viewBox="0 0 48 48" aria-hidden="true">
                <rect x="8" y="12"
                      width="32" height="32" rx="3"/>
                <path d="M24 2 V18 M16 10 H32"/>
                <path d="M16 26 H20 M28 26 H32
                         M16 34 H20 M28 34 H32"/>
            </svg>

            <div>
                <span>Departments</span>
                <strong><?= count($departments) ?></strong>
            </div>

        </article>

    <?php endif; ?>

    <article class="staff-stat">

        <svg viewBox="0 0 48 48" aria-hidden="true">
            <path d="M24 4 L41 11 V24
                     C41 35 24 44 24 44
                     C24 44 7 35 7 24 V11 Z"/>
            <path d="M16 24 L22 30 L33 18"/>
        </svg>

        <div>
            <span>Access Level</span>

            <strong class="staff-role">
                <?= h($role) ?>
            </strong>
        </div>

    </article>

</div>

    <?php if ($message): ?>
        <p class="success-message" role="status">
            <?= h($message) ?>
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error-message" role="alert">
            <?= h($error) ?>
        </p>
    <?php endif; ?>

    <!-- Search Form -->
<form method="get" action="doctors.php" class="search-tools">
    <label for="search">Search Doctors</label>

    <div class="search-tools__row">
        <input type="text"
               id="search"
               name="search"
               placeholder="Doctor ID or Name"
               value="<?= h($search) ?>">

        <div class="search-tools__actions">
            <button type="submit">Search</button>
            <a href="doctors.php">Clear</a>
        </div>
    </div>
</form>

    <!-- Add and Edit Form -->

    <?php if ($isAdmin): ?>

    <section class="doctor-form">

        <h2>
            <?= $editDoctor ? 'Edit Doctor' : 'Add Doctor' ?>
        </h2>

        <form method="post" action="doctors.php">

            <input type="hidden" name="csrf"
                   value="<?= h($_SESSION['doctor_csrf']) ?>">

            <input type="hidden" name="action"
                   value="<?= $editDoctor ? 'update' : 'add' ?>">

            <input type="hidden" name="DoctorID"
                   value="<?= h($editDoctor['DoctorID'] ?? '') ?>">

            <label for="FirstName">First Name</label>
            <input type="text" id="FirstName"
                   name="FirstName" required maxlength="50"
                   value="<?= h($editDoctor['FirstName'] ?? '') ?>">

            <label for="LastName">Last Name</label>
            <input type="text" id="LastName"
                   name="LastName" required maxlength="50"
                   value="<?= h($editDoctor['LastName'] ?? '') ?>">

            <label for="Specialization">Specialization</label>
            <input type="text" id="Specialization"
                   name="Specialization" required maxlength="100"
                   value="<?= h($editDoctor['Specialization'] ?? '') ?>">

            <label for="Phone">Phone</label>
            <input type="tel" id="Phone"
                   name="Phone" maxlength="25"
                   value="<?= h($editDoctor['Phone'] ?? '') ?>">

            <label for="Email">Email</label>
            <input type="email" id="Email"
                   name="Email" maxlength="120"
                   value="<?= h($editDoctor['Email'] ?? '') ?>">

            <label for="DepartmentID">Department</label>

            <select id="DepartmentID"
                    name="DepartmentID" required>

                <option value="">Select Department</option>

                <?php foreach ($departments as $department): ?>

                    <option
                        value="<?= h($department['DepartmentID']) ?>"
                        <?= ($editDoctor['DepartmentID'] ?? '') ==
                            $department['DepartmentID']
                            ? 'selected' : '' ?>>

                        <?= h($department['DepartmentName']) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit">
                <?= $editDoctor ? 'Update Doctor' : 'Add Doctor' ?>
            </button>

            <?php if ($editDoctor): ?>
                <a href="doctors.php">Cancel</a>
            <?php endif; ?>

        </form>

    </section>

    <?php endif; ?>

    <!-- Doctors Table -->

    <h2>Doctors List</h2>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Specialization</th>
                    <th>Department</th>
                    <th>Phone</th>
                    <th>Email</th>

                    <?php if ($isAdmin): ?>
                        <th>Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>

            <tbody>

            <?php if (mysqli_num_rows($doctors) === 0): ?>

                <tr>
                    <td colspan="<?= $isAdmin ? 7 : 6 ?>">
                        No doctors found.
                    </td>
                </tr>

            <?php endif; ?>

            <?php while ($doctor = mysqli_fetch_assoc($doctors)): ?>

                <tr>

                    <td><?= h($doctor['DoctorID']) ?></td>

                    <td>
                        <?= h($doctor['FirstName'] . ' ' .
                              $doctor['LastName']) ?>
                    </td>

                    <td><?= h($doctor['Specialization']) ?></td>
                    <td><?= h($doctor['DepartmentName']) ?></td>
                    <td><?= h($doctor['Phone']) ?></td>
                    <td><?= h($doctor['Email']) ?></td>

                    <?php if ($isAdmin): ?>

                    <td>

                        <a href="doctors.php?edit=<?= h($doctor['DoctorID']) ?>">
                            Edit
                        </a>

                        <form method="post"
                              action="doctors.php"
                              class="delete-form">

                            <input type="hidden" name="csrf"
                                   value="<?= h($_SESSION['doctor_csrf']) ?>">

                            <input type="hidden"
                                   name="action"
                                   value="delete">

                            <input type="hidden"
                                   name="DoctorID"
                                   value="<?= h($doctor['DoctorID']) ?>">

                            <button type="submit">Delete</button>

                        </form>

                    </td>

                    <?php endif; ?>

                </tr>

            <?php endwhile; ?>

            </tbody>

        </table>

    </div>

</main>

<script>
    document.querySelectorAll('.delete-form').forEach(form => {
        form.addEventListener('submit', event => {
            if (!confirm('Are you sure you want to delete this doctor?')) {
                event.preventDefault();
            }
        });
    });
</script>

</body>
</html>