<?php
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hospital Dashboard</title>
    <?php require __DIR__ . '/theme-head.php'; ?>
    <link rel="stylesheet" href="weather.css">
    <link rel="stylesheet" href="hospital_services.css">
    <script src="weather.js" defer></script>
</head>
<body>
    <?php require __DIR__ . '/nav.php'; ?>

    <main>
        <?php $screenHero = 'dashboard'; require __DIR__ . '/screen-hero.php'; ?>
        <p>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></p>
        <p>Role: <?= htmlspecialchars($_SESSION['role']) ?></p>

        <?php require __DIR__ . '/hospital_services_links.php'; ?>

        <section class="beth-weather" aria-labelledby="weather-title">
            <div class="beth-weather__scene" aria-hidden="true">
                <div class="beth-weather__sun"></div>
                <div class="beth-weather__moon"></div>
                <div class="beth-weather__stars"></div>
                <div class="beth-weather__cloud"></div>
            </div>
            <div class="beth-weather__content">
                <h2 id="weather-title">Bethlehem weather</h2>
                <p class="beth-weather__phase" id="weather-phase"></p>
                <p class="beth-weather__reading" id="weather-temperature">—</p>
                <p class="beth-weather__details">
                    <span id="weather-condition"></span>
                    <span id="weather-humidity"></span>
                </p>
                <p class="beth-weather__status" id="weather-status" role="status">Loading current weather…</p>
                <div class="beth-weather__actions">
                    <button id="refresh-weather" type="button">Refresh weather</button>
                    <small>Weather data by <a href="https://open-meteo.com/">Open-Meteo</a></small>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
