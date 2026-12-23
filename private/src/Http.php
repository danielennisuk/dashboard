<?php
declare(strict_types=1);

final class Http
{
    public static function jsonBody(): array
    {
        $raw = file_get_contents('php://input');
        $data = json_decode((string) $raw, true);
        return is_array($data) ? $data : [];
    }

    public static function respond(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public static function error(string $message, int $status = 400): void
    {
        self::respond(['error' => $message], $status);
    }

    /** Requires a valid CSRF token via the X-CSRF-Token header (for JSON API calls). */
    public static function requireCsrf(): void
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!Csrf::verify($token)) {
            self::error('Invalid CSRF token', 403);
        }
    }
}
