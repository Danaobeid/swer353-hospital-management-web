<?php $hasHospitalSession = isset($_SESSION['user_id']); ?>
<nav aria-label="Main navigation">
    <svg class="hospital-mark" viewBox="0 0 104 84" aria-hidden="true" focusable="false">
        <path d="M68 27H62a8 8 0 0 1-8-8v-2a13 13 0 0 0-26 0v2a8 8 0 0 1-8 8h-3a13 13 0 0 0 0 26h3a8 8 0 0 1 8 8v5a13 13 0 0 0 26 0v-5a8 8 0 0 1 8-8h10"
              fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round"/>
        <path d="M80 11c-7 3-12 8-12 16s5 13 12 16"
              fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round"/>
        <path d="M80 11c12-5 19-1 21 7m-21 25c12 5 19 1 21-7"
              fill="none" stroke="currentColor" stroke-width="1.6"/>
        <circle cx="101" cy="18" r="1.8" fill="currentColor"/>
        <circle cx="101" cy="36" r="1.8" fill="currentColor"/>
        <circle cx="78" cy="53" r="6" fill="none" stroke="currentColor" stroke-width="2.5"/>
        <circle cx="78" cy="53" r="3" fill="var(--peach)"/>
    </svg>
    <a href="dashboard.php">Dashboard</a>

    <?php if ($hasHospitalSession && ($_SESSION['role'] ?? '') === 'Administrator'): ?>
        <a href="users.php">Manage Users</a>
    <?php endif; ?>

    <?php require __DIR__ . '/theme-toggle.php'; ?>

    <?php if ($hasHospitalSession): ?>
        <form action="logout.php" method="post">
            <button type="submit">Log out</button>
        </form>
    <?php else: ?>
        <form action="login.php" method="get">
            <button type="submit">Login</button>
        </form>
    <?php endif; ?>
</nav>
