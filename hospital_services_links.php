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

        <?php if (in_array($hospitalRole, ['Administrator', 'Receptionist'], true)): ?>
            <a class="btn" href="doctors.php">Doctors</a>
        <?php endif; ?>

        <?php if (in_array($hospitalRole, ['Administrator', 'Doctor'], true)): ?>
            <a class="btn" href="medical_records.php">Medical Records</a>
        <?php endif; ?>

        <a class="btn" href="our_doctors.php">Our Doctors</a>

    </section>
<?php endif; ?>