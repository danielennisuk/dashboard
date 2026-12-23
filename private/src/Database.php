<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            $isNew = !file_exists(DASH_DB_PATH);
            $pdo = new PDO('sqlite:' . DASH_DB_PATH);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->exec('PRAGMA foreign_keys = ON');
            self::$pdo = $pdo;

            self::migrate();

            if ($isNew) {
                @chmod(DASH_DB_PATH, 0600);
                self::seedDefaults();
            }
        }

        return self::$pdo;
    }

    private static function migrate(): void
    {
        $schema = file_get_contents(DASH_PRIVATE_DIR . '/schema.sql');
        self::$pdo->exec($schema);
    }

    private static function seedDefaults(): void
    {
        $defaults = [
            ['New York', 'America/New_York'],
            ['London', 'Europe/London'],
            ['Tokyo', 'Asia/Tokyo'],
        ];
        $stmt = self::$pdo->prepare('INSERT INTO world_clocks (label, timezone, sort_order) VALUES (?, ?, ?)');
        foreach ($defaults as $i => [$label, $tz]) {
            $stmt->execute([$label, $tz, $i]);
        }
    }
}
