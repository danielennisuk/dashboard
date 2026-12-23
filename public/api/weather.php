<?php
declare(strict_types=1);
require_once __DIR__ . '/../../private/bootstrap.php';
Auth::requireLogin();

$lat = Settings::get('weather_lat');
$lon = Settings::get('weather_lon');
if ($lat === null || $lon === null) {
    Http::respond(['configured' => false]);
}

try {
    $data = Weather::current((float) $lat, (float) $lon, Settings::get('weather_timezone', 'auto'));
    $data['configured'] = true;
    $data['location_name'] = Settings::get('weather_name', '');
    Http::respond($data);
} catch (Throwable $e) {
    Http::error('Weather lookup failed', 502);
}
