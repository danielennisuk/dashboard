<?php
declare(strict_types=1);
require_once __DIR__ . '/../private/bootstrap.php';
Auth::requireLogin();

$user = Auth::user();
$displayName = Settings::get('display_name', '') ?: $user['username'];
$quote = Quotes::ofTheDay();
$csrfToken = Csrf::token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard</title>
<link rel="stylesheet" href="<?= asset_v('/assets/css/app.css') ?>">
</head>
<body>
<div id="bg-layer" class="bg-layer"></div>
<div class="bg-overlay"></div>

<div class="app" data-app-name="<?= htmlspecialchars(DASH_APP_NAME) ?>" data-display-name="<?= htmlspecialchars($displayName) ?>" data-csrf="<?= htmlspecialchars($csrfToken) ?>">

    <header class="topbar">
        <div class="toolbar" id="toolbar">
            <button class="icon-btn" data-panel="links" title="Links">
                <svg viewBox="0 0 24 24"><path fill="currentColor" d="M10.59 13.41a1 1 0 0 1 0-1.41l3-3a1 1 0 1 1 1.41 1.41l-3 3a1 1 0 0 1-1.41 0zM8.46 15.54a3 3 0 0 1 0-4.24l3-3a3 3 0 0 1 4.24 4.24l-1.06 1.06a1 1 0 1 1-1.41-1.41l1.06-1.06a1 1 0 1 0-1.41-1.41l-3 3a1 1 0 0 0 0 1.41 1 1 0 1 1-1.42 1.41z"/></svg>
                <span>Links</span>
            </button>
            <button class="icon-btn" data-panel="focus" title="Focus">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="5" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="1.4" fill="currentColor"/></svg>
                <span>Focus</span>
            </button>
            <button class="icon-btn" data-panel="notes" title="Notes">
                <svg viewBox="0 0 24 24"><path d="M6 3h9l3 3v15H6z" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M9 9h6M9 12h6M9 15h4" stroke="currentColor" stroke-width="1.4"/></svg>
                <span>Notes</span>
            </button>
            <button class="icon-btn" data-panel="sounds" title="Sounds">
                <svg viewBox="0 0 24 24"><path d="M4 10v4h4l5 4V6L8 10z" fill="currentColor"/><path d="M16 9a4 4 0 0 1 0 6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
                <span>Sounds</span>
            </button>
        </div>

        <div class="status-strip-wrap">
            <div class="status-strip" id="world-clocks"></div>
            <div class="sun-event" id="sun-event"></div>
            <div class="weather-corner" id="weather-corner"></div>
        </div>
    </header>

    <main class="center-stage">
        <div class="clock" id="clock">--:--</div>
        <div class="greeting" id="greeting">Hello.</div>
    </main>

    <footer class="bottom-bar">
        <div class="location-block">
            <button class="icon-btn subtle" data-panel="settings" title="Settings">
                <svg viewBox="0 0 24 24"><path d="M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M19.4 13a7.4 7.4 0 0 0 .1-2l2-1.5-2-3.4-2.3.9a7.6 7.6 0 0 0-1.7-1L15 3.5h-4l-.5 2.5a7.6 7.6 0 0 0-1.7 1l-2.3-.9-2 3.4L6.5 11a7.4 7.4 0 0 0 0 2l-2 1.5 2 3.4 2.3-.9a7.6 7.6 0 0 0 1.7 1l.5 2.5h4l.5-2.5a7.6 7.6 0 0 0 1.7-1l2.3.9 2-3.4z" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>
            </button>
            <div class="photo-info">
                <span id="location-name" style="display:none"></span>
                <span id="photo-credit" class="photo-credit" style="display:none">Photo by <a id="photo-author" target="_blank" rel="noopener"></a> on <a id="photo-source" target="_blank" rel="noopener">Unsplash</a></span>
                <span id="weather-credit" class="photo-credit" style="display:none"><a href="https://open-meteo.com/" target="_blank" rel="noopener">Weather data by Open-Meteo.com</a></span>
            </div>
        </div>
        <div class="quote-block">
            “<?= htmlspecialchars($quote['text']) ?>”<?php if ($quote['author']): ?> <span class="quote-author">— <?= htmlspecialchars($quote['author']) ?></span><?php endif; ?>
        </div>
        <div class="focus-today" id="focus-today"></div>
    </footer>

    <!-- Links panel -->
    <aside class="panel" id="panel-links">
        <div class="panel-head"><h2>Links</h2><button class="panel-close" data-close>&times;</button></div>
        <div class="panel-body">
            <ul class="link-list" id="link-list"></ul>
            <form id="link-form" class="inline-form">
                <input type="text" name="label" placeholder="Label" required>
                <input type="url" name="url" placeholder="https://" required>
                <button type="submit">Add</button>
            </form>
        </div>
    </aside>

    <!-- Focus panel -->
    <aside class="panel" id="panel-focus">
        <div class="panel-head"><h2>Focus</h2><button class="panel-close" data-close>&times;</button></div>
        <div class="panel-body focus-panel-body">
            <div class="focus-time" id="focus-time">25:00</div>
            <div class="focus-controls">
                <button id="focus-start">Start</button>
                <button id="focus-reset">Reset</button>
            </div>
            <label class="focus-length-label">Session length (minutes)
                <input type="number" id="focus-length" value="25" min="1" max="180">
            </label>
        </div>
    </aside>

    <!-- Notes panel (replaces Momentum's browser-tabs list, which a website can't read) -->
    <aside class="panel" id="panel-notes">
        <div class="panel-head"><h2>Notes</h2><button class="panel-close" data-close>&times;</button></div>
        <div class="panel-body">
            <textarea id="notes-area" placeholder="Quick notes… (saved on this device)"></textarea>
        </div>
    </aside>

    <!-- Sounds panel -->
    <aside class="panel" id="panel-sounds">
        <div class="panel-head"><h2>Sounds</h2><button class="panel-close" data-close>&times;</button></div>
        <div class="panel-body">
            <ul class="sound-list" id="sound-list"></ul>
            <p class="panel-hint">Drop mp3 files into <code>/assets/sounds/</code> named after each track (e.g. <code>rain.mp3</code>) to enable them.</p>
        </div>
    </aside>

    <!-- Settings panel -->
    <aside class="panel" id="panel-settings">
        <div class="panel-head"><h2>Settings</h2><button class="panel-close" data-close>&times;</button></div>
        <div class="panel-body">
            <section class="settings-section">
                <h3>Profile</h3>
                <label>Display name
                    <input type="text" id="setting-display-name" placeholder="<?= htmlspecialchars($user['username']) ?>">
                </label>
                <button id="save-display-name">Save</button>
            </section>

            <section class="settings-section">
                <h3>Weather location</h3>
                <input type="text" id="location-search" placeholder="Search for a city…">
                <ul id="location-results" class="location-results"></ul>
                <p class="panel-hint" id="location-current"></p>
            </section>

            <section class="settings-section">
                <h3>Background photos</h3>
                <label>Unsplash Access Key
                    <input type="password" id="setting-unsplash-key" placeholder="Enter to set/replace">
                </label>
                <p class="panel-hint" id="unsplash-key-hint"></p>
                <label>Photo search terms
                    <input type="text" id="setting-unsplash-query" placeholder="landscape,nature">
                </label>
                <button id="save-unsplash">Save</button>
                <p class="panel-hint">Get a free key at <a href="https://unsplash.com/developers" target="_blank" rel="noopener">unsplash.com/developers</a>.</p>
                <button id="next-wallpaper">Next wallpaper</button>
                <p class="panel-hint">Fetches a new photo right now. It still rotates automatically once a day either way.</p>
            </section>

            <section class="settings-section">
                <h3>World clocks</h3>
                <ul id="clock-manage-list" class="clock-manage-list"></ul>
                <form id="clock-form" class="inline-form">
                    <input type="text" name="label" placeholder="Label (e.g. Tokyo)" required>
                    <input type="text" name="timezone" placeholder="IANA tz (e.g. Asia/Tokyo)" required>
                    <button type="submit">Add</button>
                </form>
            </section>

            <section class="settings-section">
                <h3>Password</h3>
                <input type="password" id="current-password" placeholder="Current password">
                <input type="password" id="new-password" placeholder="New password">
                <button id="save-password">Change password</button>
                <p class="panel-hint" id="password-hint"></p>
            </section>

            <section class="settings-section">
                <form method="post" action="/logout.php">
                    <?= Csrf::field() ?>
                    <button type="submit" class="logout-link">Sign out of this device</button>
                </form>
            </section>
        </div>
    </aside>
</div>

<script src="<?= asset_v('/assets/js/app.js') ?>"></script>
</body>
</html>
