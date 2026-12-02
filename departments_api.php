<?php
declare(strict_types=1);

require_once __DIR__ . '/hospital_api_common.php';

try {
    [$role, $method, $body] = apiStart(['Administrator', 'Receptionist']);

    if ($method === 'GET') {
        $search = apiText($_GET, 'q', 100);
        $sql = 'SELECT DepartmentID, DepartmentName, Location, Phone FROM department';
        $params = [];
        if ($search !== null) {
            $sql .= " WHERE DepartmentName LIKE ? ESCAPE '!' OR Location LIKE ? ESCAPE '!'";
            $params = [apiPattern($search), apiPattern($search)];
        }
        $rows = apiRows($conn, $sql . ' ORDER BY DepartmentName, DepartmentID',
            $params === [] ? '' : 'ss', $params);
        apiList('departments', $rows, $role);
    }

    if ($role !== 'Administrator') {
        apiReply(403, ['error' => 'Only administrators can modify departments.']);
    }

    $action = apiAction($body, ['create', 'update', 'delete'], $role);
    if ($action === 'delete') {
        $id = apiId($body, 'DepartmentID');
        [$changed] = apiWrite($conn, 'DELETE FROM department WHERE DepartmentID = ?', 'i', [$id]);
        if ($changed === 0) {
            apiReply(404, ['error' => 'Department not found.']);
        }
        apiReply(200, ['message' => 'Department deleted.']);
    }

    $fields = [
        apiText($body, 'DepartmentName', 100, true),
        apiText($body, 'Location', 100),
        apiText($body, 'Phone', 25),
    ];

    if ($action === 'create') {
        [, $id] = apiWrite($conn,
            'INSERT INTO department (DepartmentName, Location, Phone) VALUES (?, ?, ?)',
            'sss', $fields);
        apiReply(201, ['message' => 'Department created.', 'DepartmentID' => $id]);
    }

    $id = apiId($body, 'DepartmentID');
    [$changed] = apiWrite($conn,
        'UPDATE department SET DepartmentName = ?, Location = ?, Phone = ? WHERE DepartmentID = ?',
        'sssi', [...$fields, $id]);
    if ($changed === 0 && apiRows($conn,
        'SELECT DepartmentID FROM department WHERE DepartmentID = ?', 'i', [$id]) === []) {
        apiReply(404, ['error' => 'Department not found.']);
    }

    apiReply(200, ['message' => 'Department saved.', 'DepartmentID' => $id]);
} catch (Throwable $error) {
    apiError($error, [
        1062 => 'A department with this name already exists.',
        1451 => 'This department cannot be deleted while doctors are linked to it.',
    ]);
}
