<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Settings.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/Weather.php';
require_once __DIR__ . '/src/Unsplash.php';
require_once __DIR__ . '/src/Quotes.php';
require_once __DIR__ . '/src/Http.php';

header('Content-Security-Policy: frame-ancestors ' . DASH_FRAME_ANCESTORS);
header('X-Content-Type-Options: nosniff');

Database::get();
Auth::startSession();

/** Cache-busting query string for a public asset, based on its mtime. */
function asset_v(string $webrootRelativePath): string
{
    $file = DASH_PUBLIC_DIR . $webrootRelativePath;
    $mtime = @filemtime($file);
    return $webrootRelativePath . '?v=' . ($mtime ?: time());
}
