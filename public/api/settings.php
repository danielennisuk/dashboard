<?php
declare(strict_types=1);
require_once __DIR__ . '/../../private/bootstrap.php';
Auth::requireLogin();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $key = Settings::get('unsplash_key', '');
    Http::respond([
        'unsplash_key_set' => $key !== '' && $key !== null,
        'unsplash_key_hint' => $key ? '••••' . substr($key, -4) : '',
        'unsplash_query' => Settings::get('unsplash_query', 'landscape,nature'),
        'weather_name' => Settings::get('weather_name', ''),
        'weather_lat' => Settings::get('weather_lat'),
        'weather_lon' => Settings::get('weather_lon'),
        'weather_timezone' => Settings::get('weather_timezone', 'auto'),
        'display_name' => Settings::get('display_name', ''),
    ]);
}

if ($method === 'POST') {
    Http::requireCsrf();
    $body = Http::jsonBody();

    if (array_key_exists('unsplash_key', $body) && trim((string) $body['unsplash_key']) !== '') {
        Settings::set('unsplash_key', trim((string) $body['unsplash_key']));
    }
    if (array_key_exists('display_name', $body)) {
        Settings::set('display_name', trim((string) $body['display_name']));
    }
    if (array_key_exists('unsplash_query', $body)) {
        $q = trim((string) $body['unsplash_query']);
        Settings::set('unsplash_query', $q !== '' ? $q : 'landscape,nature');
    }
    if (array_key_exists('weather_lat', $body) && array_key_exists('weather_lon', $body)) {
        Settings::set('weather_lat', (string) (float) $body['weather_lat']);
        Settings::set('weather_lon', (string) (float) $body['weather_lon']);
        Settings::set('weather_name', trim((string) ($body['weather_name'] ?? '')));
        Settings::set('weather_timezone', trim((string) ($body['weather_timezone'] ?? 'auto')));
    }
    Http::respond(['ok' => true]);
}

Http::error('Method not allowed', 405);
