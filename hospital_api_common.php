<?php
declare(strict_types=1);

function apiReply(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function apiStart(array $readRoles): array
{
    global $conn;

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        apiReply(405, ['error' => 'Method not allowed.']);
    }

    require_once __DIR__ . '/auth.php';

    $role = $_SESSION['role'];
    if (!in_array($role, $readRoles, true)) {
        apiReply(403, ['error' => 'Access denied.']);
    }

    if ($method === 'GET') {
        return [$role, $method, []];
    }

    if ($role === 'Doctor') {
        apiReply(403, ['error' => 'This role has read-only access.']);
    }

    $token = $_SESSION['student2_csrf'] ?? '';
    if ($token === '' || !hash_equals($token, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
        apiReply(403, ['error' => 'Refresh the list and try again.']);
    }

    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
    if ($type !== 'application/json') {
        apiReply(415, ['error' => 'Use Content-Type: application/json.']);
    }

    $body = json_decode(file_get_contents('php://input'));
    if (!$body instanceof stdClass) {
        apiReply(400, ['error' => 'A JSON object is required.']);
    }

    return [$role, $method, (array) $body];
}

function apiList(string $key, array $rows, string $role, array $extra = []): void
{
    $response = [$key => $rows] + $extra;
    if ($role !== 'Doctor') {
        $_SESSION['student2_csrf'] ??= bin2hex(random_bytes(32));
        $response['csrfToken'] = $_SESSION['student2_csrf'];
    }
    apiReply(200, $response);
}

function apiText(array $input, string $key, int $max, bool $required = false): ?string
{
    $value = $input[$key] ?? '';
    if (!is_string($value) || preg_match('//u', $value) !== 1) {
        apiReply(422, ['error' => "$key must be valid text."]);
    }

    $value = trim($value);
    if ($value === '') {
        if ($required) {
            apiReply(422, ['error' => "$key is required."]);
        }
        return null;
    }

    if (preg_match_all('/./us', $value) > $max) {
        apiReply(422, ['error' => "$key must be at most $max characters."]);
    }

    return $value;
}

function apiId(array $input, string $key): int
{
    $value = $input[$key] ?? null;
    $id = (is_int($value) || (is_string($value) && ctype_digit($value)))
        ? filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647],
        ])
        : false;

    if ($id === false) {
        apiReply(422, ['error' => "$key must be a valid positive ID."]);
    }
    return $id;
}

function apiDoctorId(): int
{
    $doctorId = (int) ($_SESSION['doctor_id'] ?? 0);
    if ($doctorId < 1) {
        apiReply(403, ['error' => 'Your account is not linked to a doctor.']);
    }
    return $doctorId;
}

function apiEnum(array $input, string $key, array $allowed, bool $required = true): ?string
{
    $value = apiText($input, $key, 30, $required);
    if ($value !== null && !in_array($value, $allowed, true)) {
        apiReply(422, ['error' => "$key has an invalid value."]);
    }
    return $value;
}

function apiDate(string $value, string $format, string $field): string
{
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
    if ($date === false || $date->format($format) !== $value
        || (int) $date->format('Y') < 1000) {
        apiReply(422, ['error' => "$field has an invalid date or time."]);
    }
    return $value;
}

function apiPattern(?string $text): string
{
    return '%' . strtr($text ?? '', ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
}

function apiQuery(mysqli $conn, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = mysqli_prepare($conn, $sql);
    try {
        if ($types !== '') {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        return $stmt;
    } catch (Throwable $error) {
        mysqli_stmt_close($stmt);
        throw $error;
    }
}

function apiRows(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $stmt = apiQuery($conn, $sql, $types, $params);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

function apiWrite(mysqli $conn, string $sql, string $types, array $params): array
{
    $stmt = apiQuery($conn, $sql, $types, $params);
    $result = [mysqli_stmt_affected_rows($stmt), mysqli_stmt_insert_id($stmt)];
    mysqli_stmt_close($stmt);
    return $result;
}

function apiAction(array $body, array $allowed, string $role): string
{
    $action = $body['action'] ?? null;
    if (!in_array($action, $allowed, true)) {
        apiReply(400, ['error' => 'Invalid action.']);
    }
    if ($action === 'delete' && $role !== 'Administrator') {
        apiReply(403, ['error' => 'Only administrators can delete records.']);
    }
    return $action;
}

function apiError(Throwable $error, array $messages = []): void
{
    if ($error instanceof mysqli_sql_exception) {
        $code = (int) $error->getCode();
        if (isset($messages[$code])) {
            apiReply($code === 1452 ? 422 : 409, ['error' => $messages[$code]]);
        }
        if (in_array($code, [1205, 1213], true)) {
            apiReply(503, ['error' => 'The record is busy. Try again.']);
        }
        error_log('Hospital API database error, code ' . $code);
    } else {
        error_log('Hospital API error: ' . get_class($error));
    }

    apiReply(500, ['error' => 'The request could not be completed.']);
}
