<?php
declare(strict_types=1);

define('DASH_PRIVATE_DIR', __DIR__);
define('DASH_DB_PATH', __DIR__ . '/db.sqlite');
define('DASH_CACHE_DIR', __DIR__ . '/cache');

// Web root folder, and the app name sent to Open-Meteo and Unsplash.
define('DASH_PUBLIC_DIR', dirname(__DIR__) . '/public');
define('DASH_APP_NAME', 'my-dashboard');

// Who may show the dashboard in a frame: itself and Firefox extensions
// (their origins are random per install, so only the scheme can be named).
define('DASH_FRAME_ANCESTORS', "'self' moz-extension:");

define('DASH_LOGIN_MAX_FAILURES', 10);
define('DASH_LOGIN_WINDOW_SECONDS', 900);

$secretFile = __DIR__ . '/secret.key';
if (!file_exists($secretFile)) {
    file_put_contents($secretFile, bin2hex(random_bytes(32)));
    chmod($secretFile, 0600);
}
define('DASH_APP_SECRET', trim(file_get_contents($secretFile)));

define('DASH_REMEMBER_COOKIE', 'dash_remember');
define('DASH_REMEMBER_DAYS', 400); // ~13 months, matches browser cookie max lifetime
define('DASH_SESSION_NAME', 'dash_sess');
