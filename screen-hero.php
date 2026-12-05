<?php
$screenHeroes = [
    'dashboard' => ['Hospital Dashboard', '', 'M29 34h122a8 8 0 0 1 8 8v80a8 8 0 0 1-8 8H29a8 8 0 0 1-8-8V42a8 8 0 0 1 8-8ZM69 146h42M90 130v16', 'M32 81h25l12-16 10 30 16-40 13 26h40'],
    'departments' => ['Departments', 'Find departments and their locations.', 'M38 145V61h31m73 84V61h-31M69 145V38h42v107M28 145h124M81 145v-26h18v26M50 82h7m-7 20h7m66-20h7m-7 20h7', 'M90 57v23m-12-12h24'],
    'patients' => ['Patients', 'Find patients by name or ID.', 'M35 42h110a9 9 0 0 1 9 9v80a9 9 0 0 1-9 9H35a9 9 0 0 1-9-9V51a9 9 0 0 1 9-9Zm45 35a13 13 0 1 1-26 0 13 13 0 0 1 26 0ZM43 118v-7a13 13 0 0 1 13-13h22a13 13 0 0 1 13 13v7', 'M104 76h33m-33 18h24m-24 18h30'],
    'appointments' => ['Appointments', 'Find visits by patient, doctor, date, or status.', 'M41 47h98a9 9 0 0 1 9 9v80a9 9 0 0 1-9 9H41a9 9 0 0 1-9-9V56a9 9 0 0 1 9-9Zm-9 31h116M57 34v26m66-26v26', 'm69 111 13 13 29-29'],
    'users' => ['Manage Users', 'Create accounts and manage access.', 'M90 27c17 9 34 14 48 16v47c0 30-21 51-48 64-27-13-48-34-48-64V43c14-2 31-7 48-16Z', 'M101 72a11 11 0 1 1-22 0 11 11 0 0 1 22 0ZM68 115v-7a15 15 0 0 1 15-15h14a15 15 0 0 1 15 15v7'],
    'login' => ['Hospital Login', 'Sign in to access your dashboard.', 'M55 76V63a35 35 0 0 1 70 0v13M51 76h78a10 10 0 0 1 10 10v47a10 10 0 0 1-10 10H51a10 10 0 0 1-10-10V86a10 10 0 0 1 10-10Z', 'M98 102a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8 8v14'],
    'reset-password' => ['Reset password', '', 'M107 34a31 31 0 1 1-22 53L48 124v17H29v-21l39-39a31 31 0 0 1 39-47Z', 'M123 57a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z'],
];
[$screenTitle, $screenDescription, $screenOutline, $screenAccent] = $screenHeroes[$screenHero];
?>
<header class="screen-hero screen-hero--<?= htmlspecialchars($screenHero, ENT_QUOTES, 'UTF-8') ?>">
    <div class="screen-hero__text">
        <h1><?= htmlspecialchars($screenTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if ($screenDescription !== ''): ?>
            <p><?= htmlspecialchars($screenDescription, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </div>
    <svg class="screen-hero__art" viewBox="0 0 180 180" aria-hidden="true" focusable="false">
        <circle class="screen-hero__orbit" cx="90" cy="90" r="84" />
        <path class="screen-hero__outline" d="<?= $screenOutline ?>" />
        <path class="screen-hero__accent" pathLength="100" d="<?= $screenAccent ?>" />
    </svg>
</header>
