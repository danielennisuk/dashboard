<?php
declare(strict_types=1);
require_once __DIR__ . '/../../private/bootstrap.php';
Auth::requireLogin();

$db = Database::get();
$method = $_SERVER['REQUEST_METHOD'];

function validDate(string $d): bool
{
    return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
}

if ($method === 'GET') {
    $date = (string) ($_GET['date'] ?? date('Y-m-d'));
    if (!validDate($date)) {
        Http::error('Invalid date.');
    }
    $stmt = $db->prepare('SELECT seconds FROM focus_daily WHERE date = ?');
    $stmt->execute([$date]);
    $seconds = (int) ($stmt->fetchColumn() ?: 0);
    Http::respond(['date' => $date, 'seconds' => $seconds]);
}

if ($method === 'POST') {
    Http::requireCsrf();
    $body = Http::jsonBody();
    $date = (string) ($body['date'] ?? date('Y-m-d'));
    $seconds = (int) ($body['seconds'] ?? 0);
    if (!validDate($date) || $seconds <= 0 || $seconds > 86400) {
        Http::error('Invalid date or seconds.');
    }
    $stmt = $db->prepare(
        'INSERT INTO focus_daily (date, seconds) VALUES (:date, :seconds)
         ON CONFLICT(date) DO UPDATE SET seconds = seconds + excluded.seconds'
    );
    $stmt->execute(['date' => $date, 'seconds' => $seconds]);

    $stmt = $db->prepare('SELECT seconds FROM focus_daily WHERE date = ?');
    $stmt->execute([$date]);
    Http::respond(['date' => $date, 'seconds' => (int) $stmt->fetchColumn()]);
}

Http::error('Method not allowed', 405);
