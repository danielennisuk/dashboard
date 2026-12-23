<?php
declare(strict_types=1);

final class Quotes
{
    public static function ofTheDay(): array
    {
        $quotes = require __DIR__ . '/quotes_data.php';
        $index = intdiv((int) date('z') + (int) date('Y') * 366, 1) % count($quotes);
        return $quotes[$index];
    }
}
