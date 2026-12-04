<?php
declare(strict_types=1);

require_once __DIR__ . '/hospital_api_common.php';

function appointmentList(mysqli $conn, string $role, array $statuses): void
{
    $filters = [];
    $params = [];
    $types = '';

    if ($role === 'Doctor') {
        $filters[] = 'a.DoctorID = ?';
        $params[] = apiDoctorId();
        $types .= 'i';
    }

    foreach (['patient' => ['a.PatientID', 'p'], 'doctor' => ['a.DoctorID', 'd']] as $key => [$id, $alias]) {
        $value = apiText($_GET, $key, 120);
        if ($value === null) {
            continue;
        }

        if (ctype_digit($value)) {
            $filters[] = "$id = ?";
            $params[] = $value;
        } else {
            $filters[] = "CONCAT_WS(' ', $alias.FirstName, $alias.LastName) LIKE ? ESCAPE '!'";
            $params[] = apiPattern($value);
        }
        $types .= 's';
    }

    $date = apiText($_GET, 'date', 10);
    if ($date !== null) {
        $date = apiDate($date, 'Y-m-d', 'date');
        $filters[] = 'a.AppointmentDate BETWEEN ? AND ?';
        $params[] = $date . ' 00:00:00';
        $params[] = $date . ' 23:59:59';
        $types .= 'ss';
    }

    $status = apiEnum($_GET, 'status', $statuses, false);
    if ($status !== null) {
        $filters[] = 'a.Status = ?';
        $params[] = $status;
        $types .= 's';
    }

    $sql = "SELECT a.AppointmentID, a.PatientID, a.DoctorID, a.AppointmentDate, a.Reason, a.Status,
                   CONCAT_WS(' ', p.FirstName, p.LastName) AS PatientName,
                   CONCAT_WS(' ', d.FirstName, d.LastName) AS DoctorName
            FROM appointment a
            JOIN patient p ON p.PatientID = a.PatientID
            JOIN doctor d ON d.DoctorID = a.DoctorID";
    if ($filters !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $filters);
    }

    apiList('appointments', apiRows($conn, $sql . ' ORDER BY a.AppointmentDate DESC, a.AppointmentID DESC',
        $types, $params), $role);
}

function appointmentFields(array $body, array $statuses): array
{
    $dateTime = str_replace('T', ' ', apiText($body, 'AppointmentDate', 19, true));
    if (strlen($dateTime) === 16) {
        $dateTime .= ':00';
    }

    return [
        apiId($body, 'PatientID'),
        apiId($body, 'DoctorID'),
        apiDate($dateTime, 'Y-m-d H:i:s', 'AppointmentDate'),
        apiText($body, 'Reason', 255),
        apiEnum($body, 'Status', $statuses, false),
    ];
}

$transaction = false;

try {
    [$role, $method, $body] = apiStart(['Administrator', 'Receptionist', 'Doctor']);
    $statuses = ['Scheduled', 'Completed', 'Cancelled'];

    if ($method === 'GET') {
        if (($_GET['options'] ?? null) === 'doctors') {
            if ($role === 'Doctor') {
                apiReply(403, ['error' => 'Access denied.']);
            }
            $search = apiPattern(apiText($_GET, 'q', 120));
            $rows = apiRows($conn,
                "SELECT DoctorID, FirstName, LastName, Specialization
                 FROM doctor
                 WHERE CONCAT_WS(' ', FirstName, LastName) LIKE ? ESCAPE '!'
                 ORDER BY LastName, FirstName, DoctorID", 's', [$search]);
            apiList('doctors', $rows, $role);
        }
        appointmentList($conn, $role, $statuses);
    }

    $action = apiAction($body, ['create', 'update', 'update_status', 'delete'], $role);

    if ($action === 'create') {
        $fields = appointmentFields($body, $statuses);
        $fields[4] ??= 'Scheduled';
        [, $id] = apiWrite($conn,
            'INSERT INTO appointment (PatientID, DoctorID, AppointmentDate, Reason, Status)
             VALUES (?, ?, ?, ?, ?)', 'iisss', $fields);
        apiReply(201, ['message' => 'Appointment created.', 'AppointmentID' => $id]);
    }

    $id = apiId($body, 'AppointmentID');

    if ($action === 'delete') {
        [$changed] = apiWrite($conn, 'DELETE FROM appointment WHERE AppointmentID = ?', 'i', [$id]);
        if ($changed === 0) {
            apiReply(404, ['error' => 'Appointment not found.']);
        }
        apiReply(200, ['message' => 'Appointment deleted.']);
    }

    $fields = $action === 'update' ? appointmentFields($body, $statuses) : [];
    $status = $action === 'update_status' ? apiEnum($body, 'Status', $statuses) : $fields[4];

    mysqli_begin_transaction($conn);
    $transaction = true;

    $rows = apiRows($conn, 'SELECT PatientID, DoctorID FROM appointment WHERE AppointmentID = ? FOR UPDATE',
        'i', [$id]);
    if ($rows === []) {
        mysqli_rollback($conn);
        apiReply(404, ['error' => 'Appointment not found.']);
    }

    if ($action === 'update_status') {
        apiWrite($conn, 'UPDATE appointment SET Status = ? WHERE AppointmentID = ?',
            'si', [$status, $id]);
    } else {
        $current = $rows[0];
        if (($fields[0] !== (int) $current['PatientID'] || $fields[1] !== (int) $current['DoctorID'])
            && apiRows($conn, 'SELECT RecordID FROM medicalrecord WHERE AppointmentID = ? FOR UPDATE',
                'i', [$id]) !== []) {
            mysqli_rollback($conn);
            apiReply(409, ['error' => 'The patient or doctor cannot change after a medical record is linked.']);
        }

        apiWrite($conn,
            'UPDATE appointment SET PatientID = ?, DoctorID = ?, AppointmentDate = ?, Reason = ?,
             Status = COALESCE(?, Status) WHERE AppointmentID = ?',
            'iisssi', [...$fields, $id]);
    }

    mysqli_commit($conn);
    $transaction = false;
    apiReply(200, ['message' => 'Appointment saved.', 'AppointmentID' => $id]);
} catch (Throwable $error) {
    if ($transaction) {
        mysqli_rollback($conn);
    }
    apiError($error, [
        1451 => 'This appointment cannot be deleted while a medical record is linked.',
        1452 => 'Select an existing patient and doctor.',
    ]);
}
