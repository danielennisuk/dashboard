<?php
declare(strict_types=1);

final class Settings
{
    public static function get(string $key, ?string $default = null): ?string
    {
        $stmt = Database::get()->prepare('SELECT value FROM settings WHERE key = ?');
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        return $value === false ? $default : $value;
    }

    public static function set(string $key, ?string $value): void
    {
        $stmt = Database::get()->prepare(
            'INSERT INTO settings (key, value) VALUES (:key, :value)
             ON CONFLICT(key) DO UPDATE SET value = excluded.value'
        );
        $stmt->execute(['key' => $key, 'value' => $value]);
    }

    public static function all(): array
    {
        $rows = Database::get()->query('SELECT key, value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        return $rows;
    }
}
