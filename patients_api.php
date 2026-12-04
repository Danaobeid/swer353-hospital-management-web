<?php
declare(strict_types=1);

require_once __DIR__ . '/hospital_api_common.php';

try {
    [$role, $method, $body] = apiStart(['Administrator', 'Receptionist', 'Doctor']);

    if ($method === 'GET') {
        $filters = [];
        $params = [];
        $types = '';
        if ($role === 'Doctor') {
            $filters[] = 'EXISTS (
                SELECT 1 FROM appointment a
                WHERE a.PatientID = p.PatientID AND a.DoctorID = ?
            )';
            $types .= 'i';
            $params[] = apiDoctorId();
        }

        $search = apiText($_GET, 'q', 120);
        if ($search !== null && ctype_digit($search)) {
            $filters[] = 'p.PatientID = ?';
            $types .= 's';
            $params[] = $search;
        } elseif ($search !== null) {
            $filters[] = "CONCAT_WS(' ', p.FirstName, p.LastName) LIKE ? ESCAPE '!'";
            $types .= 's';
            $params[] = apiPattern($search);
        }

        $sql = 'SELECT p.PatientID, p.FirstName, p.LastName, p.DateOfBirth,
                       p.Gender, p.Phone, p.Email, p.Address, p.BloodType FROM patient p';
        if ($filters !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $filters);
        }

        apiList('patients', apiRows($conn, $sql . ' ORDER BY p.LastName, p.FirstName, p.PatientID',
            $types, $params), $role);
    }

    $action = apiAction($body, ['create', 'update', 'delete'], $role);
    if ($action === 'delete') {
        $id = apiId($body, 'PatientID');
        [$changed] = apiWrite($conn, 'DELETE FROM patient WHERE PatientID = ?', 'i', [$id]);
        if ($changed === 0) {
            apiReply(404, ['error' => 'Patient not found.']);
        }
        apiReply(200, ['message' => 'Patient deleted.']);
    }

    $birthDate = apiDate(apiText($body, 'DateOfBirth', 10, true), 'Y-m-d', 'DateOfBirth');
    if ($birthDate > (new DateTimeImmutable('now', new DateTimeZone('Asia/Hebron')))->format('Y-m-d')) {
        apiReply(422, ['error' => 'DateOfBirth cannot be in the future.']);
    }
    $email = apiText($body, 'Email', 120);
    if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        apiReply(422, ['error' => 'Enter a valid email address.']);
    }

    $fields = [
        apiText($body, 'FirstName', 50, true),
        apiText($body, 'LastName', 50, true),
        $birthDate,
        apiEnum($body, 'Gender', ['Male', 'Female', 'Other']),
        apiText($body, 'Phone', 25),
        $email,
        apiText($body, 'Address', 255),
        apiEnum($body, 'BloodType', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], false),
    ];

    if ($action === 'create') {
        [, $id] = apiWrite($conn,
            'INSERT INTO patient (FirstName, LastName, DateOfBirth, Gender, Phone, Email, Address, BloodType)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'ssssssss', $fields);
        apiReply(201, ['message' => 'Patient created.', 'PatientID' => $id]);
    }

    $id = apiId($body, 'PatientID');
    [$changed] = apiWrite($conn,
        'UPDATE patient SET FirstName = ?, LastName = ?, DateOfBirth = ?, Gender = ?,
         Phone = ?, Email = ?, Address = ?, BloodType = ? WHERE PatientID = ?',
        'ssssssssi', [...$fields, $id]);
    if ($changed === 0 && apiRows($conn,
        'SELECT PatientID FROM patient WHERE PatientID = ?', 'i', [$id]) === []) {
        apiReply(404, ['error' => 'Patient not found.']);
    }

    apiReply(200, ['message' => 'Patient saved.', 'PatientID' => $id]);
} catch (Throwable $error) {
    apiError($error, [
        1062 => 'A patient with this email already exists.',
        1451 => 'This patient cannot be deleted while appointments or medical records are linked.',
    ]);
}
