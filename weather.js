(() => {
    'use strict';

    const card = document.querySelector('.beth-weather');
    if (!card) return;

    const phase = document.getElementById('weather-phase');
    const temperature = document.getElementById('weather-temperature');
    const humidity = document.getElementById('weather-humidity');
    const condition = document.getElementById('weather-condition');
    const status = document.getElementById('weather-status');
    const refreshButton = document.getElementById('refresh-weather');

    const query = new URLSearchParams(window.location.search);
    const preview = query.get('weather-preview');
    const timezone = 'Asia/Hebron';

    const localClock = new Intl.DateTimeFormat('sv-SE', {
        timeZone: timezone, year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
    });

    let solarTimes = new Map();
    let lastUpdated = '';

    function showPhase(value) {
        card.dataset.phase = value;
        phase.textContent = value === 'day' ? 'Daytime' : 'Nighttime';
    }

    function updatePhase() {
        if (preview === 'day' || preview === 'night') {
            showPhase(preview);
            return;
        }
        if (preview === 'cycle') return;

        const now = localClock.format(new Date()).replace(' ', 'T');
        const times = solarTimes.get(now.slice(0, 10));
        // Use Bethlehem local hours while the sunrise and sunset data loads.
        const isDay = times ? now >= times.sunrise && now < times.sunset
            : now.slice(11, 16) >= '06:00' && now.slice(11, 16) < '18:00';
        showPhase(isDay ? 'day' : 'night');
    }

    function describeWeather(code) {
        if (code === 0) return 'Clear';
        if (code === 1 || code === 2) return 'Partly cloudy';
        if (code === 3) return 'Overcast';
        if (code === 45 || code === 48) return 'Fog';
        if (code >= 51 && code <= 57) return 'Drizzle';
        if (code >= 61 && code <= 67) return 'Rain';
        if ((code >= 71 && code <= 77) || code === 85 || code === 86) return 'Snow';
        if (code >= 80 && code <= 82) return 'Rain showers';
        if (code >= 95 && code <= 99) return 'Thunderstorm';
        return '';
    }

    async function loadWeather() {
        if (refreshButton.disabled) return;
        refreshButton.disabled = true;
        status.textContent = 'Updating weather…';

        const url = new URL('https://api.open-meteo.com/v1/forecast');
        url.search = new URLSearchParams({
            latitude: '31.7054',
            longitude: '35.2024',
            timezone,
            current: 'temperature_2m,relative_humidity_2m,weather_code',
            daily: 'sunrise,sunset',
            forecast_days: '2'
        }).toString();

        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000);

        try {
            const response = await fetch(url, { signal: controller.signal });
            if (!response.ok) throw new Error('Weather request failed');

            const { current, daily } = await response.json();
            const degrees = current?.temperature_2m;
            const moisture = current?.relative_humidity_2m;

            if (Array.isArray(daily?.time)) {
                const nextSolarTimes = new Map();
                daily.time.forEach((date, index) => {
                    const sunrise = daily.sunrise?.[index];
                    const sunset = daily.sunset?.[index];
                    if (typeof sunrise === 'string' && typeof sunset === 'string') {
                        nextSolarTimes.set(date, { sunrise, sunset });
                    }
                });
                if (nextSolarTimes.size) solarTimes = nextSolarTimes;
                updatePhase();
            }

            if (!Number.isFinite(degrees) || !Number.isFinite(moisture)) {
                throw new Error('Weather data is incomplete');
            }

            temperature.textContent = `${degrees} °C`;
            humidity.textContent = `Humidity ${moisture}%`;
            condition.textContent = describeWeather(current.weather_code);
            lastUpdated = typeof current.time === 'string' ? current.time.slice(11, 16) : '';
            status.textContent = lastUpdated ? `Updated at ${lastUpdated} · Bethlehem time` : 'Weather updated.';
        } catch {
            status.textContent = lastUpdated
                ? `Refresh failed · Showing the ${lastUpdated} reading`
                : 'Weather is unavailable. Try refreshing.';
        } finally {
            clearTimeout(timeout);
            refreshButton.disabled = false;
        }
    }

    if (preview === 'cycle') {
        showPhase('day');
        setInterval(() => showPhase(card.dataset.phase === 'day' ? 'night' : 'day'), 3200);
    } else {
        updatePhase();
        setInterval(updatePhase, 1000);
    }

    refreshButton.addEventListener('click', loadWeather);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            updatePhase();
            loadWeather();
        }
    });

    loadWeather();
    setInterval(loadWeather, 15 * 60 * 1000);
})();
