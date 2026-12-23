<?php
declare(strict_types=1);

final class Weather
{
    private const WMO_CODES = [
        0 => ['Clear sky', 'clear'],
        1 => ['Mainly clear', 'clear'],
        2 => ['Partly cloudy', 'cloudy'],
        3 => ['Overcast', 'cloudy'],
        45 => ['Fog', 'fog'],
        48 => ['Depositing rime fog', 'fog'],
        51 => ['Light drizzle', 'rain'],
        53 => ['Drizzle', 'rain'],
        55 => ['Dense drizzle', 'rain'],
        56 => ['Freezing drizzle', 'rain'],
        57 => ['Dense freezing drizzle', 'rain'],
        61 => ['Slight rain', 'rain'],
        63 => ['Rain', 'rain'],
        65 => ['Heavy rain', 'rain'],
        66 => ['Freezing rain', 'rain'],
        67 => ['Heavy freezing rain', 'rain'],
        71 => ['Slight snow', 'snow'],
        73 => ['Snow', 'snow'],
        75 => ['Heavy snow', 'snow'],
        77 => ['Snow grains', 'snow'],
        80 => ['Slight rain showers', 'rain'],
        81 => ['Rain showers', 'rain'],
        82 => ['Violent rain showers', 'rain'],
        85 => ['Slight snow showers', 'snow'],
        86 => ['Heavy snow showers', 'snow'],
        95 => ['Thunderstorm', 'storm'],
        96 => ['Thunderstorm with hail', 'storm'],
        99 => ['Thunderstorm with heavy hail', 'storm'],
    ];

    public static function describe(int $code): array
    {
        return self::WMO_CODES[$code] ?? ['Unknown', 'clear'];
    }

    public static function geocodeSearch(string $query): array
    {
        $url = 'https://geocoding-api.open-meteo.com/v1/search?' . http_build_query([
            'name' => $query,
            'count' => 8,
            'language' => 'en',
            'format' => 'json',
        ]);
        $data = self::fetchJson($url);
        $results = [];
        foreach ($data['results'] ?? [] as $r) {
            $parts = array_filter([$r['name'] ?? null, $r['admin1'] ?? null, $r['country'] ?? null]);
            $results[] = [
                'name' => implode(', ', $parts),
                'lat' => $r['latitude'],
                'lon' => $r['longitude'],
                'timezone' => $r['timezone'] ?? 'auto',
            ];
        }
        return $results;
    }

    public static function current(float $lat, float $lon, string $timezone): array
    {
        $url = 'https://api.open-meteo.com/v1/forecast?' . http_build_query([
            'latitude' => $lat,
            'longitude' => $lon,
            'current' => 'temperature_2m,apparent_temperature,weather_code,relative_humidity_2m,wind_speed_10m',
            'daily' => 'sunrise,sunset',
            'timezone' => $timezone !== '' ? $timezone : 'auto',
            'temperature_unit' => 'celsius',
            'wind_speed_unit' => 'kmh',
            'forecast_days' => 2,
        ]);
        $data = self::fetchJson($url);

        $current = $data['current'] ?? [];
        [$description, $icon] = self::describe((int) ($current['weather_code'] ?? 0));

        return [
            'temperature' => round($current['temperature_2m'] ?? 0),
            'feels_like' => round($current['apparent_temperature'] ?? 0),
            'humidity' => $current['relative_humidity_2m'] ?? null,
            'wind_speed' => $current['wind_speed_10m'] ?? null,
            'description' => $description,
            'icon' => $icon,
            'sunrise' => $data['daily']['sunrise'][0] ?? null,
            'sunset' => $data['daily']['sunset'][0] ?? null,
            'sunrise_tomorrow' => $data['daily']['sunrise'][1] ?? null,
        ];
    }

    private static function fetchJson(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_USERAGENT => DASH_APP_NAME,
        ]);
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $status >= 400) {
            throw new RuntimeException('Weather service request failed');
        }
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : [];
    }
}
