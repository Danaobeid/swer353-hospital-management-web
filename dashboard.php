<?php
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hospital Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require __DIR__ . '/nav.php'; ?>

    <main>
        <h1>Hospital Dashboard</h1>
        <p>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></p>
        <p>Role: <?= htmlspecialchars($_SESSION['role']) ?></p>

      <section class="weather-card" aria-labelledby="weather-title">
    <div class="weather-content">
        <h2 id="weather-title">Bethlehem weather</h2>

        <p id="weather-result" role="status" aria-live="polite">
            Loading current weather…
        </p>

        <div class="weather-actions">
            <button id="refresh-weather" type="button">Refresh weather</button>
            <small>
                Weather data by
                <a href="https://open-meteo.com/">Open-Meteo</a>
            </small>
        </div>
    </div>
</section>
    </main>

    <script>
        const weatherResult = document.getElementById('weather-result');
        const refreshButton = document.getElementById('refresh-weather');

        async function loadWeather() {
            refreshButton.disabled = true;
            weatherResult.textContent = 'Loading current weather…';

            const url = new URL('https://api.open-meteo.com/v1/forecast');
            url.searchParams.set('latitude', '31.7054');
            url.searchParams.set('longitude', '35.2024');
            url.searchParams.set('current', 'temperature_2m,relative_humidity_2m');

            try {
                const response = await fetch(url, {
                    signal: AbortSignal.timeout(10000)
                });

                if (!response.ok) {
                    throw new Error('Weather request failed');
                }

                const data = await response.json();
                const temperature = data.current?.temperature_2m;
                const humidity = data.current?.relative_humidity_2m;

                if (!Number.isFinite(temperature) || !Number.isFinite(humidity)) {
                    throw new Error('Weather data is incomplete');
                }

                weatherResult.textContent =
                    `Temperature: ${temperature} °C · Humidity: ${humidity}%`;
            } catch {
                weatherResult.textContent =
                    'Weather is unavailable. Please try again.';
            } finally {
                refreshButton.disabled = false;
            }
        }

        refreshButton.addEventListener('click', loadWeather);
        loadWeather();
    </script>
</body>
</html>