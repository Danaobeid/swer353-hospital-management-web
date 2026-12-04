<?php

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');

    echo json_encode([
        'error' => 'Method not allowed'
    ]);

    exit;
}

try {

    require_once __DIR__ . '/../../db.php';

    $sql = "SELECT
                d.DoctorID,
                d.FirstName,
                d.LastName,
                d.Specialization,
                dep.DepartmentName
            FROM doctor d
            JOIN department dep
            ON d.DepartmentID = dep.DepartmentID
            ORDER BY d.DoctorID";

    $result = mysqli_query($conn, $sql);

    $doctors = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $doctors[] = $row;
    }

    http_response_code(200);

    echo json_encode(
        $doctors,
        JSON_UNESCAPED_UNICODE
    );

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'error' => 'Unable to load doctors'
    ]);
}