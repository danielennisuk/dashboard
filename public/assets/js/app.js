(() => {
    'use strict';

    const app = document.querySelector('.app');
    const csrfToken = app.dataset.csrf;
    const displayName = app.dataset.displayName;

    async function api(url, options = {}) {
        const opts = Object.assign({ headers: {} }, options);
        opts.headers = Object.assign({ 'Content-Type': 'application/json' }, opts.headers);
        if (options.method && options.method !== 'GET') {
            opts.headers['X-CSRF-Token'] = csrfToken;
        }
        const res = await fetch(url, opts);
        if (!res.ok) {
            const body = await res.json().catch(() => ({}));
            throw new Error(body.error || `Request failed (${res.status})`);
        }
        return res.json();
    }

    // ---------------- Clock & greeting ----------------
    function pad(n) { return String(n).padStart(2, '0'); }

    function tickClock(now) {
        document.getElementById('clock').textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}`;

        const hour = now.getHours();
        const part = hour < 12 ? 'morning' : hour < 18 ? 'afternoon' : 'evening';
        document.getElementById('greeting').textContent = `Good ${part}, ${displayName}.`;
    }

    // ---------------- Background photo ----------------
    function showCredit(photo) {
        const credit = document.getElementById('photo-credit');
        if (!photo || !photo.author_name || !/^https:\/\//.test(photo.author_link || '')) {
            credit.style.display = 'none';
            return;
        }
        const author = document.getElementById('photo-author');
        author.textContent = photo.author_name;
        author.href = photo.author_link;
        document.getElementById('photo-source').href =
            `https://unsplash.com/?utm_source=${encodeURIComponent(app.dataset.appName)}&utm_medium=referral`;
        credit.style.display = '';
    }

    function applyBackgroundData(data) {
        showCredit(data.configured ? data.photo : null);
        const locationEl = document.getElementById('location-name');
        if (data.configured && data.photo) {
            const img = new Image();
            img.onload = () => {
                document.getElementById('bg-layer').style.setProperty('--bg-image', `url("${data.photo.url_regular}")`);
                document.getElementById('bg-layer').style.backgroundImage = `url("${data.photo.url_regular}")`;
            };
            img.src = data.photo.url_regular;

            if (data.photo.location) {
                locationEl.textContent = data.photo.location;
                locationEl.style.display = '';
            } else {
                locationEl.style.display = 'none';
            }
        } else {
            locationEl.style.display = 'none';
        }
    }

    async function loadBackground() {
        try {
            applyBackgroundData(await api('/api/background.php'));
        } catch (e) {
            document.getElementById('location-name').style.display = 'none';
        }
    }
    loadBackground();

    async function cycleWallpaper() {
        const btn = document.getElementById('next-wallpaper');
        const hint = document.getElementById('unsplash-key-hint');
        btn.disabled = true;
        btn.textContent = 'Fetching…';
        try {
            const data = await api('/api/background.php', { method: 'POST', body: JSON.stringify({}) });
            if (!data.configured) {
                hint.textContent = 'Set an Unsplash key above first.';
            } else {
                applyBackgroundData(data);
            }
        } catch (e) {
            hint.textContent = e.message;
        } finally {
            btn.disabled = false;
            btn.textContent = 'Next wallpaper';
        }
    }

    // ---------------- World clocks ----------------
    let worldClocks = [];
    async function loadWorldClocks() {
        const data = await api('/api/clocks.php');
        worldClocks = data.clocks;
        renderWorldClocks(new Date());
    }

    let sunTimes = null; // { sunrise, sunset, sunriseTomorrow } as Date objects, or null

    function nextSunEvent(now) {
        if (!sunTimes) return null;
        if (now < sunTimes.sunrise) return { label: 'Sunrise', time: sunTimes.sunrise };
        if (now < sunTimes.sunset) return { label: 'Sunset', time: sunTimes.sunset };
        if (sunTimes.sunriseTomorrow) return { label: 'Sunrise', time: sunTimes.sunriseTomorrow };
        return null;
    }

    function renderSunEvent(now) {
        const el = document.getElementById('sun-event');
        const sunEvent = nextSunEvent(now);
        if (sunEvent) {
            const timeStr = sunEvent.time.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: false });
            el.innerHTML = `<div class="wc-time">${timeStr}</div><div class="wc-label">${sunEvent.label}</div>`;
            el.style.display = '';
        } else {
            el.innerHTML = '';
            el.style.display = 'none';
        }
    }

    function renderWorldClocks(now) {
        const strip = document.getElementById('world-clocks');
        strip.innerHTML = '';

        worldClocks.forEach((c) => {
            try {
                const time = new Intl.DateTimeFormat('en-US', {
                    timeZone: c.timezone, hour: 'numeric', minute: '2-digit', hour12: false,
                }).format(now);
                const el = document.createElement('div');
                el.className = 'wc-item';
                el.innerHTML = `<div class="wc-time">${time}</div><div class="wc-label">${escapeHtml(c.label)}</div>`;
                strip.appendChild(el);
            } catch (e) { /* invalid timezone, skip */ }
        });
    }
    loadWorldClocks();

    function tick() {
        const now = new Date();
        tickClock(now);
        renderWorldClocks(now);
        renderSunEvent(now);
    }
    tick();
    setInterval(tick, 1000);

    // ---------------- Weather ----------------
    const WEATHER_ICONS_SVG = {
        clear: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2.4M12 19.1v2.4M21.5 12h-2.4M4.9 12H2.5M18.4 5.6l-1.7 1.7M7.3 16.7l-1.7 1.7M18.4 18.4l-1.7-1.7M7.3 7.3 5.6 5.6"/></svg>',
        cloudy: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M7 18h10.5a3.5 3.5 0 0 0 .4-6.98A5 5 0 0 0 8.2 9.1 4 4 0 0 0 7 18z"/></svg>',
        fog: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 13h11a3 3 0 0 0 .3-5.98A4.5 4.5 0 0 0 9 6.2 3.5 3.5 0 0 0 6.5 13z"/><path d="M4 17h16M6 20h12"/></svg>',
        rain: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M7 13h10.5a3.5 3.5 0 0 0 .4-6.98A5 5 0 0 0 8.2 4.1 4 4 0 0 0 7 13z"/><path d="M8 17.5 7 20M12 17.5l-1 2.5M16 17.5l-1 2.5"/></svg>',
        snow: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M7 13h10.5a3.5 3.5 0 0 0 .4-6.98A5 5 0 0 0 8.2 4.1 4 4 0 0 0 7 13z"/><path d="M8 17v3M8 17l-1.5 1M8 17l1.5 1M16 17v3M16 17l-1.5 1M16 17l1.5 1M12 18v3M12 18l-1.5 1M12 18l1.5 1"/></svg>',
        storm: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M7 12h10.5a3.5 3.5 0 0 0 .4-6.98A5 5 0 0 0 8.2 3.1 4 4 0 0 0 7 12z"/><path d="M13 13l-3 4h3l-2 4"/></svg>',
    };

    async function loadWeather() {
        try {
            const data = await api('/api/weather.php');
            const corner = document.getElementById('weather-corner');

            if (!data.configured) {
                corner.innerHTML = '';
                sunTimes = null;
                document.getElementById('weather-credit').style.display = 'none';
                return;
            }

            document.getElementById('weather-credit').style.display = '';
            const town = (data.location_name || 'My location').split(',')[0].trim();
            corner.innerHTML = `
                <div class="weather-icon-row">${WEATHER_ICONS_SVG[data.icon] || ''}<span class="weather-temp-top">${data.temperature}°C</span></div>
                <div class="weather-town">${escapeHtml(town)}</div>
            `;

            sunTimes = (data.sunrise && data.sunset) ? {
                sunrise: new Date(data.sunrise),
                sunset: new Date(data.sunset),
                sunriseTomorrow: data.sunrise_tomorrow ? new Date(data.sunrise_tomorrow) : null,
            } : null;
        } catch (e) { /* weather is optional until configured */ }
    }
    loadWeather();
    setInterval(loadWeather, 1000 * 60 * 15);

    // ---------------- Panels ----------------
    document.querySelectorAll('[data-panel]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const panel = document.getElementById(`panel-${btn.dataset.panel}`);
            document.querySelectorAll('.panel.open').forEach((p) => { if (p !== panel) p.classList.remove('open'); });
            panel.classList.toggle('open');
            if (panel.classList.contains('open')) {
                if (btn.dataset.panel === 'links') loadLinks();
                if (btn.dataset.panel === 'sounds') loadSounds();
                if (btn.dataset.panel === 'settings') loadSettingsPanel();
            }
        });
    });
    document.querySelectorAll('[data-close]').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('.panel').classList.remove('open'));
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') document.querySelectorAll('.panel.open').forEach((p) => p.classList.remove('open'));
    });

    // ---------------- Links ----------------
    async function loadLinks() {
        const data = await api('/api/links.php');
        const list = document.getElementById('link-list');
        list.innerHTML = '';
        data.links.forEach((link) => {
            const li = document.createElement('li');
            li.innerHTML = '<a target="_blank" rel="noopener"></a><button class="row-remove">&times;</button>';
            const anchor = li.querySelector('a');
            anchor.textContent = link.label;
            if (/^(https?|mailto):/i.test(link.url)) anchor.href = link.url;
            li.querySelector('.row-remove').addEventListener('click', async () => {
                await api('/api/links.php', { method: 'DELETE', body: JSON.stringify({ id: link.id }) });
                loadLinks();
            });
            list.appendChild(li);
        });
    }

    document.getElementById('link-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const label = form.label.value.trim();
        const url = form.url.value.trim();
        if (!label || !url) return;
        try {
            await api('/api/links.php', { method: 'POST', body: JSON.stringify({ label, url }) });
            form.reset();
            loadLinks();
        } catch (err) {
            alert(err.message);
        }
    });

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // ---------------- Focus timer ----------------
    let focusInterval = null;
    let focusRemaining = 25 * 60;
    let focusElapsedSinceSave = 0;

    function renderFocusTime() {
        const m = Math.floor(focusRemaining / 60);
        const s = focusRemaining % 60;
        document.getElementById('focus-time').textContent = `${pad(m)}:${pad(s)}`;
    }

    document.getElementById('focus-length').addEventListener('change', (e) => {
        if (!focusInterval) {
            focusRemaining = Math.max(1, parseInt(e.target.value, 10) || 25) * 60;
            renderFocusTime();
        }
    });

    document.getElementById('focus-start').addEventListener('click', (e) => {
        if (focusInterval) {
            clearInterval(focusInterval);
            focusInterval = null;
            e.target.textContent = 'Start';
            saveFocusSeconds();
            return;
        }
        e.target.textContent = 'Pause';
        focusInterval = setInterval(() => {
            focusRemaining = Math.max(0, focusRemaining - 1);
            focusElapsedSinceSave += 1;
            renderFocusTime();
            if (focusElapsedSinceSave >= 30) saveFocusSeconds();
            if (focusRemaining === 0) {
                clearInterval(focusInterval);
                focusInterval = null;
                document.getElementById('focus-start').textContent = 'Start';
                saveFocusSeconds();
            }
        }, 1000);
    });

    document.getElementById('focus-reset').addEventListener('click', () => {
        clearInterval(focusInterval);
        focusInterval = null;
        document.getElementById('focus-start').textContent = 'Start';
        saveFocusSeconds();
        focusRemaining = (parseInt(document.getElementById('focus-length').value, 10) || 25) * 60;
        renderFocusTime();
    });

    function localDate() {
        const d = new Date();
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }

    async function saveFocusSeconds() {
        if (focusElapsedSinceSave <= 0) return;
        const seconds = focusElapsedSinceSave;
        focusElapsedSinceSave = 0;
        try {
            const data = await api('/api/focus.php', {
                method: 'POST', keepalive: true, body: JSON.stringify({ date: localDate(), seconds }),
            });
            renderFocusToday(data.seconds);
        } catch (e) { /* retry silently on next save */ }
    }

    function renderFocusToday(seconds) {
        const m = Math.round(seconds / 60);
        document.getElementById('focus-today').textContent = `Focused today: ${m}m`;
    }

    async function loadFocusToday() {
        const data = await api(`/api/focus.php?date=${localDate()}`);
        renderFocusToday(data.seconds);
    }
    loadFocusToday();
    renderFocusTime();

    // keepalive (set in saveFocusSeconds) lets the request finish after the page closes.
    window.addEventListener('pagehide', saveFocusSeconds);

    // ---------------- Notes (per-device, localStorage) ----------------
    const notesArea = document.getElementById('notes-area');
    notesArea.value = localStorage.getItem('dash_notes') || '';
    notesArea.addEventListener('input', () => localStorage.setItem('dash_notes', notesArea.value));

    // ---------------- Sounds ----------------
    const SOUND_TRACKS = [
        { key: 'rain', label: 'Rain' },
        { key: 'ocean', label: 'Ocean' },
        { key: 'forest', label: 'Forest' },
        { key: 'cafe', label: 'Café' },
        { key: 'fire', label: 'Fireplace' },
        { key: 'wind', label: 'Wind' },
    ];
    const soundAudios = {};
    let soundsLoaded = false;

    function loadSounds() {
        if (soundsLoaded) return;
        soundsLoaded = true;
        const list = document.getElementById('sound-list');
        list.innerHTML = '';
        SOUND_TRACKS.forEach((track) => {
            const src = `/assets/sounds/${track.key}.mp3`;
            const audio = new Audio(src);
            audio.loop = true;
            audio.volume = 0.6;
            soundAudios[track.key] = audio;

            const li = document.createElement('li');
            li.innerHTML = `<span>${track.label}</span><button class="row-remove" data-key="${track.key}">▶</button>`;
            const btn = li.querySelector('button');
            btn.addEventListener('click', () => {
                if (audio.paused) {
                    audio.play().then(() => { btn.textContent = '⏸'; }).catch(() => {
                        btn.textContent = '—';
                        btn.disabled = true;
                        li.querySelector('span').textContent += ' (file missing)';
                    });
                } else {
                    audio.pause();
                    btn.textContent = '▶';
                }
            });
            list.appendChild(li);
        });
    }

    // ---------------- Settings panel ----------------
    let settingsLoaded = false;
    async function loadSettingsPanel() {
        if (settingsLoaded) return;
        settingsLoaded = true;

        const data = await api('/api/settings.php');
        document.getElementById('setting-display-name').value = displayName || '';
        document.getElementById('unsplash-key-hint').textContent = data.unsplash_key_set
            ? `Currently set (${data.unsplash_key_hint})` : 'Not set — background photos are disabled.';
        document.getElementById('setting-unsplash-query').value = data.unsplash_query || '';
        document.getElementById('location-current').textContent = data.weather_name
            ? `Current: ${data.weather_name}` : 'No location set yet.';

        loadClockManageList();
    }

    document.getElementById('save-display-name').addEventListener('click', async () => {
        const name = document.getElementById('setting-display-name').value.trim();
        await api('/api/settings.php', { method: 'POST', body: JSON.stringify({ display_name: name }) });
        location.reload();
    });

    document.getElementById('save-unsplash').addEventListener('click', async () => {
        const key = document.getElementById('setting-unsplash-key').value.trim();
        const query = document.getElementById('setting-unsplash-query').value.trim();
        const payload = { unsplash_query: query };
        if (key) payload.unsplash_key = key;
        await api('/api/settings.php', { method: 'POST', body: JSON.stringify(payload) });
        document.getElementById('setting-unsplash-key').value = '';
        loadBackground();
        settingsLoaded = false;
        loadSettingsPanel();
    });

    document.getElementById('next-wallpaper').addEventListener('click', cycleWallpaper);

    let locationSearchTimer = null;
    document.getElementById('location-search').addEventListener('input', (e) => {
        clearTimeout(locationSearchTimer);
        const q = e.target.value.trim();
        const results = document.getElementById('location-results');
        if (q.length < 2) { results.innerHTML = ''; return; }
        locationSearchTimer = setTimeout(async () => {
            const data = await api(`/api/location_search.php?q=${encodeURIComponent(q)}`);
            results.innerHTML = '';
            data.results.forEach((loc) => {
                const li = document.createElement('li');
                li.textContent = loc.name;
                li.addEventListener('click', async () => {
                    await api('/api/settings.php', {
                        method: 'POST',
                        body: JSON.stringify({
                            weather_lat: loc.lat, weather_lon: loc.lon,
                            weather_name: loc.name, weather_timezone: loc.timezone,
                        }),
                    });
                    document.getElementById('location-current').textContent = `Current: ${loc.name}`;
                    document.getElementById('location-search').value = '';
                    results.innerHTML = '';
                    loadWeather();
                });
                results.appendChild(li);
            });
        }, 350);
    });

    async function loadClockManageList() {
        const data = await api('/api/clocks.php');
        const list = document.getElementById('clock-manage-list');
        list.innerHTML = '';
        data.clocks.forEach((c) => {
            const li = document.createElement('li');
            li.innerHTML = `<span>${escapeHtml(c.label)} (${escapeHtml(c.timezone)})</span>
                <button class="row-remove" data-id="${c.id}">&times;</button>`;
            li.querySelector('.row-remove').addEventListener('click', async () => {
                await api('/api/clocks.php', { method: 'DELETE', body: JSON.stringify({ id: c.id }) });
                loadClockManageList();
                loadWorldClocks();
            });
            list.appendChild(li);
        });
    }

    document.getElementById('clock-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const label = form.label.value.trim();
        const timezone = form.timezone.value.trim();
        if (!label || !timezone) return;
        try {
            await api('/api/clocks.php', { method: 'POST', body: JSON.stringify({ label, timezone }) });
            form.reset();
            loadClockManageList();
            loadWorldClocks();
        } catch (err) {
            alert(err.message);
        }
    });

    document.getElementById('save-password').addEventListener('click', async () => {
        const current_password = document.getElementById('current-password').value;
        const new_password = document.getElementById('new-password').value;
        const hint = document.getElementById('password-hint');
        try {
            await api('/api/account.php', { method: 'POST', body: JSON.stringify({ current_password, new_password }) });
            hint.textContent = 'Password updated. Other devices have been signed out.';
            document.getElementById('current-password').value = '';
            document.getElementById('new-password').value = '';
        } catch (err) {
            hint.textContent = err.message;
        }
    });
})();
