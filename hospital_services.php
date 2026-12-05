<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
require_once __DIR__ . '/auth.php';

$titles = [
    'departments' => 'Departments',
    'patients' => 'Patients',
    'appointments' => 'Appointments',
];

$service = $_GET['service'] ?? '';

if (!is_string($service) || !isset($titles[$service])) {
    http_response_code(404);
    exit('Screen not found.');
}

$role = $_SESSION['role'];
$isAdmin = $role === 'Administrator';

if (!in_array($role, ['Administrator', 'Receptionist', 'Doctor'], true)
    || ($service === 'departments' && $role === 'Doctor')) {
    http_response_code(403);
    exit('Access denied.');
}

$canEdit = $isAdmin || ($role === 'Receptionist' && $service !== 'departments');
$title = $titles[$service];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?> | Hospital</title>
    <?php require __DIR__ . '/theme-head.php'; ?>
    <link rel="stylesheet" href="hospital_services.css">
    <script src="hospital_services.js" defer></script>
</head>
<body>
    <?php require __DIR__ . '/nav.php'; ?>

    <main class="hospital-services"
          data-service="<?= $service ?>"
          data-edit="<?= (int) $canEdit ?>"
          data-delete="<?= (int) $isAdmin ?>">
        <?php require __DIR__ . '/hospital_services_links.php'; ?>

        <?php $screenHero = $service; require __DIR__ . '/screen-hero.php'; ?>

        <form id="service-search" class="service-form" aria-label="Search <?= $title ?>">
            <div id="service-filters" class="service-fields"></div>
            <button type="submit">Search</button>
        </form>

        <p id="service-error" role="alert" hidden></p>
        <p id="service-message" role="status">Loading records…</p>

        <?php if ($canEdit): ?>
            <button type="button" id="service-add">Add record</button>

            <form id="service-editor" class="service-form" hidden>
                <h2 id="editor-title">Add record</h2>
                <div id="editor-fields" class="service-fields"></div>
                <div class="service-actions">
                    <button type="submit">Save</button>
                    <button type="button" id="editor-close">Cancel</button>
                </div>
            </form>
        <?php endif; ?>

        <div class="table-responsive">
            <table id="service-table" aria-label="<?= $title ?>">
                <thead></thead>
                <tbody></tbody>
            </table>
        </div>
    </main>
</body>
</html>