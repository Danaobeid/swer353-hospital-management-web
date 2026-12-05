<?php
require_once __DIR__ . '/auth.php';

$role = $_SESSION['role'];
$isAdmin = $role === 'Administrator';
$doctorID = (int) ($_SESSION['doctor_id'] ?? 0);

// Check permissions
if (!$isAdmin && ($role !== 'Doctor' || $doctorID < 1)) {
    http_response_code(403);
    exit('Access denied.');
}

if (empty($_SESSION['record_csrf'])) {
    $_SESSION['record_csrf'] = bin2hex(random_bytes(32));
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';

// Add, update and delete medical records
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['record_csrf'],
        $_POST['csrf'] ?? ''
    )) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $action = $_POST['action'] ?? '';
    $recordID = filter_var(
        $_POST['RecordID'] ?? '',
        FILTER_VALIDATE_INT
    );

    try {

        if ($action === 'delete') {

            if (!$isAdmin) {
                http_response_code(403);
                exit('Access denied.');
            }

            if (!$recordID || $recordID < 1) {
                throw new Exception('Invalid record ID.');
            }

            $stmt = mysqli_prepare($conn,
                "DELETE FROM medicalrecord
                 WHERE RecordID = ?");

            mysqli_stmt_bind_param($stmt, "i", $recordID);
            mysqli_stmt_execute($stmt);

            $message = mysqli_stmt_affected_rows($stmt) > 0
                ? 'Medical record deleted successfully.'
                : 'Record not found.';

            mysqli_stmt_close($stmt);

        } elseif ($action === 'add' || $action === 'update') {

            $appointmentID = filter_var(
                $_POST['AppointmentID'] ?? '',
                FILTER_VALIDATE_INT
            );

            $recordDate = trim($_POST['RecordDate'] ?? '');
            $symptoms = trim($_POST['Symptoms'] ?? '');
            $diagnosis = trim($_POST['Diagnosis'] ?? '');
            $treatment = trim($_POST['Treatment'] ?? '');
            $notes = trim($_POST['Notes'] ?? '');

            if (!$appointmentID || $appointmentID < 1 ||
                $recordDate === '' || $diagnosis === '') {
                throw new Exception(
                    'Please fill in all required fields.'
                );
            }

            $date = DateTime::createFromFormat(
                'Y-m-d', $recordDate
            );

            if (!$date ||
                $date->format('Y-m-d') !== $recordDate) {
                throw new Exception('Invalid record date.');
            }

            foreach ([$symptoms, $diagnosis,
                      $treatment, $notes] as $value) {
                if (strlen($value) > 10000) {
                    throw new Exception('Text is too long.');
                }
            }

            // Start transaction
            mysqli_begin_transaction($conn);

            // Get patient and doctor from appointment
            $stmt = mysqli_prepare($conn,
                "SELECT PatientID, DoctorID
                 FROM appointment
                 WHERE AppointmentID = ?
                 FOR UPDATE");

            mysqli_stmt_bind_param(
                $stmt, "i", $appointmentID
            );

            mysqli_stmt_execute($stmt);

            $appointment = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmt)
            );

            mysqli_stmt_close($stmt);

            if (!$appointment) {
                throw new Exception('Appointment not found.');
            }

            $patientID = (int)$appointment['PatientID'];
            $appointmentDoctorID =
                (int)$appointment['DoctorID'];

            // Doctor can only use assigned appointments
            if (!$isAdmin &&
                $appointmentDoctorID !== $doctorID) {

                throw new Exception(
                    'You cannot access this appointment.'
                );
            }

            if ($action === 'add') {

                $sql = "INSERT INTO medicalrecord
                    (PatientID, DoctorID, AppointmentID,
                     RecordDate, Symptoms, Diagnosis,
                     Treatment, Notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt, "iiisssss",
                    $patientID,
                    $appointmentDoctorID,
                    $appointmentID,
                    $recordDate,
                    $symptoms,
                    $diagnosis,
                    $treatment,
                    $notes
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $message = 'Medical record added successfully.';

            } else {

                if (!$recordID || $recordID < 1) {
                    throw new Exception('Invalid record ID.');
                }

                // Check ownership before updating
                $check = mysqli_prepare($conn,
                    "SELECT DoctorID
                     FROM medicalrecord
                     WHERE RecordID = ?
                     FOR UPDATE");

                mysqli_stmt_bind_param(
                    $check, "i", $recordID
                );

                mysqli_stmt_execute($check);

                $existing = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($check)
                );

                mysqli_stmt_close($check);

                if (!$existing) {
                    throw new Exception('Record not found.');
                }

                if (!$isAdmin &&
                    (int)$existing['DoctorID'] !== $doctorID) {

                    throw new Exception(
                        'You cannot edit this record.'
                    );
                }

                $sql = "UPDATE medicalrecord SET
                    PatientID = ?,
                    DoctorID = ?,
                    AppointmentID = ?,
                    RecordDate = ?,
                    Symptoms = ?,
                    Diagnosis = ?,
                    Treatment = ?,
                    Notes = ?
                    WHERE RecordID = ?";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt, "iiisssssi",
                    $patientID,
                    $appointmentDoctorID,
                    $appointmentID,
                    $recordDate,
                    $symptoms,
                    $diagnosis,
                    $treatment,
                    $notes,
                    $recordID
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $message =
                    'Medical record updated successfully.';
            }

            mysqli_commit($conn);

        } else {
            throw new Exception('Invalid action.');
        }

    } catch (mysqli_sql_exception $e) {

        mysqli_rollback($conn);

        if ($e->getCode() === 1062) {
            $error =
                'A medical record already exists for this appointment.';
        } elseif ($e->getCode() === 1452) {
            $error = 'Invalid related record.';
        } else {
            error_log($e->getMessage());
            $error = 'Database operation failed.';
        }

    } catch (Exception $e) {

        mysqli_rollback($conn);
        $error = $e->getMessage();
    }

    $_SESSION['record_message'] = $message;
    $_SESSION['record_error'] = $error;

    header('Location: medical_records.php');
    exit;
}

$message = $_SESSION['record_message'] ?? '';
$error = $_SESSION['record_error'] ?? '';

unset(
    $_SESSION['record_message'],
    $_SESSION['record_error']
);

// Search medical records
$search = trim($_GET['search'] ?? '');
$keyword = '%' . $search . '%';

$sql = "SELECT m.*,
        CONCAT(p.FirstName, ' ', p.LastName) AS PatientName,
        CONCAT(d.FirstName, ' ', d.LastName) AS DoctorName
        FROM medicalrecord m
        JOIN patient p ON m.PatientID = p.PatientID
        JOIN doctor d ON m.DoctorID = d.DoctorID
        WHERE (
            CAST(m.PatientID AS CHAR) LIKE ?
            OR CAST(m.AppointmentID AS CHAR) LIKE ?
            OR CONCAT(p.FirstName, ' ', p.LastName) LIKE ?
        )";

if (!$isAdmin) {
    $sql .= " AND m.DoctorID = ?";
}

$sql .= " ORDER BY m.RecordID DESC";

$stmt = mysqli_prepare($conn, $sql);

if ($isAdmin) {

    mysqli_stmt_bind_param(
        $stmt, "sss",
        $keyword, $keyword, $keyword
    );

} else {

    mysqli_stmt_bind_param(
        $stmt, "sssi",
        $keyword, $keyword, $keyword, $doctorID
    );
}

mysqli_stmt_execute($stmt);

$records = mysqli_stmt_get_result($stmt);

// Get selected record for editing
$editRecord = null;

if (isset($_GET['edit'])) {

    $editID = filter_var(
        $_GET['edit'], FILTER_VALIDATE_INT
    );

    if (!$editID || $editID < 1) {
        http_response_code(400);
        exit('Invalid record ID.');
    }

    $sql = "SELECT * FROM medicalrecord
            WHERE RecordID = ?";

    if (!$isAdmin) {
        $sql .= " AND DoctorID = ?";
    }

    $editStmt = mysqli_prepare($conn, $sql);

    if ($isAdmin) {

        mysqli_stmt_bind_param(
            $editStmt, "i", $editID
        );

    } else {

        mysqli_stmt_bind_param(
            $editStmt, "ii", $editID, $doctorID
        );
    }

    mysqli_stmt_execute($editStmt);

    $editRecord = mysqli_fetch_assoc(
        mysqli_stmt_get_result($editStmt)
    );

    mysqli_stmt_close($editStmt);

    if (!$editRecord) {
        http_response_code(403);
        exit('Record not found or access denied.');
    }
}

// Get available appointments
$currentAppointment =
    (int)($editRecord['AppointmentID'] ?? 0);

$sql = "SELECT a.AppointmentID,
        a.AppointmentDate,
        CONCAT(p.FirstName, ' ', p.LastName) AS PatientName,
        CONCAT(d.FirstName, ' ', d.LastName) AS DoctorName
        FROM appointment a
        JOIN patient p ON a.PatientID = p.PatientID
        JOIN doctor d ON a.DoctorID = d.DoctorID
        LEFT JOIN medicalrecord m
        ON a.AppointmentID = m.AppointmentID
        WHERE (
            m.RecordID IS NULL
            OR a.AppointmentID = ?
        )";

if (!$isAdmin) {
    $sql .= " AND a.DoctorID = ?";
}

$sql .= " ORDER BY a.AppointmentID";

$appStmt = mysqli_prepare($conn, $sql);

if ($isAdmin) {

    mysqli_stmt_bind_param(
        $appStmt, "i", $currentAppointment
    );

} else {

    mysqli_stmt_bind_param(
        $appStmt, "ii",
        $currentAppointment, $doctorID
    );
}

mysqli_stmt_execute($appStmt);

$appointments = mysqli_stmt_get_result($appStmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Medical Records</title>

    <?php require __DIR__ . '/theme-head.php'; ?>
<link rel="stylesheet" href="hospital_services.css">

    <style>

        .record-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 30px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .record-form input,
        .record-form select,
        .record-form textarea {
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
        }

        textarea {
            min-height: 90px;
            padding: 12px;
            color: var(--ink);
            background: var(--paper);
            border: 1px solid #9aadaa;
            border-radius: 8px;
            font: inherit;
            resize: vertical;
        }

        [data-bs-theme="dark"] .record-form textarea {
            background: #0c2529;
            border-color: #577e7d;
        }

        .table-container {
            overflow-x: auto;
        }

        .success-message {
            color: #176b36;
        }

        .error-message {
            color: #b42318;
        }

        .record-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        @media (max-width: 700px) {
            .record-form {
                grid-template-columns: 1fr;
            }
        }

    </style>
    <link rel="stylesheet" href="medical-records-enhancements.css?v=<?= filemtime(__DIR__ . '/medical-records-enhancements.css') ?>">

</head>

<body>

<?php require __DIR__ . '/nav.php'; ?>

<main>
   <?php require __DIR__ . '/hospital_services_links.php'; ?>

<section class="records-hero">

    <div class="records-hero-content">

        <span class="clinical-label">
            CLINICAL MANAGEMENT
        </span>

        <h1>Medical Records</h1>

        <p>
            Manage patient medical histories,
            clinical assessments and treatment plans.
        </p>

        <div class="clinical-indicator">
            <span class="clinical-dot"></span>
            Medical Records System
        </div>

    </div>

    <div class="clinical-monitor" aria-hidden="true">

        <svg class="clinical-file" viewBox="0 0 100 120" focusable="false">
            <path d="M34 24H23a9 9 0 0 0-9 9v69a9 9 0 0 0 9 9h54a9 9 0 0 0 9-9V33a9 9 0 0 0-9-9H66"/>
            <path d="M34 19h7a9 9 0 0 1 18 0h7v14H34Z"/>
            <path d="M32 51h36M32 66h24"/>
            <path class="clinical-file-check" pathLength="100" d="m34 87 10 10 22-22"/>
        </svg>

        <svg viewBox="0 0 360 140">

            <path class="monitor-track"
                  d="M0 70 H50 L60 60 L70 70
                     H100 L112 85 L125 15
                     L138 125 L151 70 H185
                     Q200 40 215 70 H250
                     L260 60 L270 70 H360"/>

            <path class="monitor-pulse"
                  d="M0 70 H50 L60 60 L70 70
                     H100 L112 85 L125 15
                     L138 125 L151 70 H185
                     Q200 40 215 70 H250
                     L260 60 L270 70 H360"/>

        </svg>

        <span class="monitor-caption">
            CLINICAL CARE
        </span>

    </div>

</section>

<div class="clinical-summary">

    <article class="clinical-stat">

        <svg viewBox="0 0 48 48" aria-hidden="true">
            <rect x="10" y="8" width="28" height="36" rx="4"/>
            <rect x="17" y="4" width="14" height="8" rx="3"/>
            <path d="M17 22 H31 M24 15 V29"/>
            <path d="M17 35 H31"/>
        </svg>

        <div>
            <span>Matching Medical Records</span>
            <strong><?= mysqli_num_rows($records) ?></strong>
        </div>

    </article>

    <article class="clinical-stat">

        <svg viewBox="0 0 48 48" aria-hidden="true">
            <rect x="5" y="10" width="38" height="33" rx="5"/>
            <path d="M5 20 H43 M15 5 V15 M33 5 V15"/>
            <path d="M15 31 L21 37 L33 26"/>
        </svg>

        <div>
            <span>Available Appointments</span>
            <strong><?= mysqli_num_rows($appointments) ?></strong>
        </div>

    </article>

    <article class="clinical-stat">

        <svg viewBox="0 0 48 48" aria-hidden="true">
            <path d="M24 4 L41 11 V24
                     C41 35 24 44 24 44
                     C24 44 7 35 7 24 V11 Z"/>
            <path d="M16 24 L22 30 L33 18"/>
        </svg>

        <div>
            <span>Access Level</span>
            <strong class="access-value">
                <?= $isAdmin ? 'Administrator' : 'Doctor' ?>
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

    <!-- Search -->

    <!-- Search -->
<form method="get" action="medical_records.php" class="search-tools">
    <label for="search">Search Records</label>

    <div class="search-tools__row">
        <input type="text"
               id="search"
               name="search"
               placeholder="Patient name, ID or Appointment ID"
               value="<?= h($search) ?>">

        <div class="search-tools__actions">
            <button type="submit">Search</button>
            <a href="medical_records.php">Clear</a>
        </div>
    </div>
</form>

    <h2>
        <?= $editRecord ? 'Edit Medical Record'
                        : 'Add Medical Record' ?>
    </h2>

    <!-- Add and Edit Form -->

    <form method="post"
          action="medical_records.php"
          class="record-form">

        <input type="hidden" name="csrf"
               value="<?= h($_SESSION['record_csrf']) ?>">

        <input type="hidden" name="action"
               value="<?= $editRecord ? 'update' : 'add' ?>">

        <input type="hidden" name="RecordID"
               value="<?= h($editRecord['RecordID'] ?? '') ?>">

        <div class="field full-width">

            <label for="AppointmentID">Appointment</label>

            <select name="AppointmentID"
                    id="AppointmentID" required>

                <option value="">Select Appointment</option>

                <?php while ($a =
                    mysqli_fetch_assoc($appointments)): ?>

                    <option
                        value="<?= h($a['AppointmentID']) ?>"
                        <?= $currentAppointment ==
                            $a['AppointmentID']
                            ? 'selected' : '' ?>>

                        #<?= h($a['AppointmentID']) ?>
                        - <?= h($a['PatientName']) ?>
                        - <?= h($a['DoctorName']) ?>
                        - <?= h($a['AppointmentDate']) ?>

                    </option>

                <?php endwhile; ?>

            </select>

            <small>
                Patient and doctor are automatically
                determined by the appointment.
            </small>

        </div>

        <div class="field">

            <label for="RecordDate">Record Date</label>

            <input type="date"
                   name="RecordDate"
                   id="RecordDate"
                   required
                   value="<?= h(
                       $editRecord['RecordDate'] ??
                       date('Y-m-d')
                   ) ?>">

        </div>

        <div class="field">


<label for="Diagnosis" class="clinical-field-label">

    <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="10" cy="10" r="7"/>
        <path d="M15 15 L22 22"/>
        <path d="M6 10 H14 M10 6 V14"/>
    </svg>

    Diagnosis

</label>

            <textarea name="Diagnosis"
                      id="Diagnosis"
                      maxlength="2500"
                      required><?= h(
                $editRecord['Diagnosis'] ?? ''
            ) ?></textarea>

        </div>

        <div class="field">


<label for="Symptoms" class="clinical-field-label">

    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M1 12 H5 L8 5 L12 19
                 L16 9 L19 12 H23"/>
    </svg>

    Symptoms

</label>

            <textarea name="Symptoms"
                      id="Symptoms"
                      maxlength="2500"><?= h(
                $editRecord['Symptoms'] ?? ''
            ) ?></textarea>

        </div>

        <div class="field">


<label for="Treatment" class="clinical-field-label">

    <svg viewBox="0 0 24 24" aria-hidden="true">
        <g transform="rotate(-45 12 12)">
            <rect x="7" y="2" width="10" height="20" rx="5"/>
            <path d="M7 12 H17"/>
        </g>
    </svg>

    Treatment

</label>

            <textarea name="Treatment"
                      id="Treatment"
                      maxlength="2500"><?= h(
                $editRecord['Treatment'] ?? ''
            ) ?></textarea>

        </div>

        <div class="field full-width">


<label for="Notes" class="clinical-field-label">

    <svg viewBox="0 0 24 24" aria-hidden="true">
        <rect x="4" y="2" width="16" height="20" rx="3"/>
        <path d="M8 7 H16 M8 12 H16 M8 17 H13"/>
    </svg>

    Notes

</label>

            <textarea name="Notes"
                      id="Notes"
                      maxlength="2500"><?= h(
                $editRecord['Notes'] ?? ''
            ) ?></textarea>

        </div>

        <div class="full-width">

            <button type="submit">

                <?= $editRecord ? 'Update Record'
                                : 'Add Record' ?>

            </button>

            <?php if ($editRecord): ?>

                <a href="medical_records.php">Cancel</a>

            <?php endif; ?>

        </div>

    </form>

    <!-- Medical Records Table -->


<div class="records-list-heading">

    <div class="records-heading-icon">

        <svg viewBox="0 0 48 48" aria-hidden="true">
            <rect x="10" y="8" width="28" height="36" rx="4"/>
            <rect x="17" y="4" width="14" height="8" rx="3"/>
            <path d="M16 22 H20 L23 16 L27 28 L30 22 H33"/>
            <path d="M17 34 H31 M17 39 H27"/>
        </svg>

    </div>

    <div>
        <span class="clinical-label">PATIENT DOCUMENTATION</span>
        <h2>Medical Records List</h2>
        <p>Review and manage clinical documentation.</p>
    </div>

</div>

    <div class="table-container">

        <table>

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Appointment</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Symptoms</th>
                    <th>Diagnosis</th>
                    <th>Treatment</th>
                    <th>Notes</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

            <?php if (mysqli_num_rows($records) === 0): ?>

                <tr>
                    <td colspan="10">
                        No medical records found.
                    </td>
                </tr>

            <?php endif; ?>

            <?php while ($record =
                mysqli_fetch_assoc($records)): ?>

                <tr>

                    <td><?= h($record['RecordID']) ?></td>

                    <td><?= h($record['AppointmentID']) ?></td>

                    <td><?= h($record['PatientName']) ?></td>

                    <td><?= h($record['DoctorName']) ?></td>

                    <td><?= h($record['RecordDate']) ?></td>

                    <td><?= h($record['Symptoms']) ?></td>

                    <td><?= h($record['Diagnosis']) ?></td>

                    <td><?= h($record['Treatment']) ?></td>

                    <td><?= h($record['Notes']) ?></td>

                    <td>

                        <div class="record-actions">

                            <a href="medical_records.php?edit=<?= h(
                                $record['RecordID']
                            ) ?>">
                                Edit
                            </a>

                            <?php if ($isAdmin): ?>

                                <form method="post"
                                      action="medical_records.php"
                                      class="delete-form">

                                    <input type="hidden"
                                           name="csrf"
                                           value="<?= h(
                                               $_SESSION['record_csrf']
                                           ) ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="delete">

                                    <input type="hidden"
                                           name="RecordID"
                                           value="<?= h(
                                               $record['RecordID']
                                           ) ?>">

                                    <button type="submit">
                                        Delete
                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    </td>

                </tr>

            <?php endwhile; ?>

            </tbody>

        </table>

    </div>

</main>

<script>

    document.querySelectorAll('.delete-form').forEach(form => {

        form.addEventListener('submit', event => {

            if (!confirm(
                'Are you sure you want to delete this medical record?'
            )) {
                event.preventDefault();
            }

        });

    });

    document.querySelector('.record-form')
        .addEventListener('submit', event => {

            const diagnosis =
                document.getElementById('Diagnosis');

            if (diagnosis.value.trim() === '') {

                event.preventDefault();

                alert('Please enter a diagnosis.');

                diagnosis.focus();
            }

        });

</script>

</body>
</html>