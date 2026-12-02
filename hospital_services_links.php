<?php
$hospitalRole = $_SESSION['role'] ?? '';
?>
<?php if (in_array($hospitalRole, ['Administrator', 'Receptionist', 'Doctor'], true)): ?>
    <section class="hospital-service-links" aria-label="Hospital services">
        <?php if ($hospitalRole !== 'Doctor'): ?>
            <a class="btn" href="hospital_services.php?service=departments">Departments</a>
        <?php endif; ?>
        <a class="btn" href="hospital_services.php?service=patients">Patients</a>
        <a class="btn" href="hospital_services.php?service=appointments">Appointments</a>
    </section>
<?php endif; ?>
