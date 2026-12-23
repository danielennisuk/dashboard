<?php
declare(strict_types=1);

final class Unsplash
{
    private const MIN_WIDTH = 1920;
    private const MIN_HEIGHT = 1080;

    /**
     * Returns today's cached background photo, fetching a new random one
     * from Unsplash the first time it's requested each day.
     */
    public static function todaysPhoto(): ?array
    {
        $cacheFile = self::cacheFileForToday();

        if (file_exists($cacheFile)) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached)) {
                return $cached;
            }
        }

        return self::cycleNext();
    }

    /**
     * Fetches a brand new random photo right now and makes it today's
     * background, overwriting whatever was cached for today. Tomorrow's
     * automatic rotation is unaffected — it fetches fresh once the cache
     * file for the new date doesn't exist yet.
     */
    public static function cycleNext(): ?array
    {
        $key = Settings::get('unsplash_key');
        if (!$key) {
            return null;
        }

        $query = Settings::get('unsplash_query', 'landscape,nature');
        $photo = self::fetchRandom($key, $query);
        if ($photo === null) {
            return null;
        }

        if (!is_dir(DASH_CACHE_DIR . '/background')) {
            mkdir(DASH_CACHE_DIR . '/background', 0700, true);
        }
        file_put_contents(self::cacheFileForToday(), json_encode($photo));
        self::triggerDownloadEvent($key, $photo['download_location'] ?? null);
        self::pruneOldCache();

        return $photo;
    }

    private static function cacheFileForToday(): string
    {
        return DASH_CACHE_DIR . '/background/' . date('Y-m-d') . '.json';
    }

    private static function fetchRandom(string $key, string $query): ?array
    {
        $url = 'https://api.unsplash.com/photos/random?' . http_build_query([
            'query' => $query,
            'orientation' => 'landscape',
            'content_filter' => 'high',
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Authorization: Client-ID ' . $key,
                'Accept-Version: v1',
            ],
        ]);
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $status >= 400) {
            return null;
        }

        $data = json_decode($body, true);
        if (!is_array($data) || empty($data['urls']['raw'])) {
            return null;
        }

        $sizedUrl = self::buildMinSizeUrl(
            $data['urls']['raw'],
            (int) ($data['width'] ?? 0),
            (int) ($data['height'] ?? 0)
        );

        return [
            'url' => $sizedUrl,
            'url_regular' => $sizedUrl,
            'download_location' => $data['links']['download_location'] ?? null,
            'author_name' => $data['user']['name'] ?? '',
            'author_link' => ($data['user']['links']['html'] ?? '') . '?' . http_build_query(['utm_source' => DASH_APP_NAME, 'utm_medium' => 'referral']),
            'location' => $data['location']['title'] ?? null,
        ];
    }

    /**
     * Builds an imgix URL from Unsplash's "raw" photo URL that guarantees
     * at least MIN_WIDTH x MIN_HEIGHT, upscaling only if the source photo
     * is smaller than that (Unsplash photos essentially never are).
     */
    private static function buildMinSizeUrl(string $rawUrl, int $nativeWidth, int $nativeHeight): string
    {
        $targetWidth = max(self::MIN_WIDTH, 2560);

        if ($nativeWidth > 0 && $nativeHeight > 0) {
            $scaleNeeded = max(self::MIN_WIDTH / $nativeWidth, self::MIN_HEIGHT / $nativeHeight);
            if ($scaleNeeded > 1) {
                // Source is smaller than our floor in at least one dimension; scale
                // up just enough that both dimensions clear MIN_WIDTH x MIN_HEIGHT.
                $targetWidth = (int) ceil($nativeWidth * $scaleNeeded);
            }
        }

        $separator = str_contains($rawUrl, '?') ? '&' : '?';
        return $rawUrl . $separator . http_build_query(['w' => $targetWidth, 'q' => 80, 'fm' => 'jpg']);
    }

    private static function triggerDownloadEvent(string $key, ?string $downloadLocation): void
    {
        if (!$downloadLocation) {
            return;
        }
        $ch = curl_init($downloadLocation);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['Authorization: Client-ID ' . $key],
        ]);
        curl_exec($ch);
        curl_close($ch);
    }

    private static function pruneOldCache(): void
    {
        $dir = DASH_CACHE_DIR . '/background';
        foreach (glob($dir . '/*.json') ?: [] as $file) {
            if (filemtime($file) < strtotime('-14 days')) {
                @unlink($file);
            }
        }
    }
}
