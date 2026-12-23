<?php
declare(strict_types=1);
require_once __DIR__ . '/../../private/bootstrap.php';
Auth::requireLogin();

$db = Database::get();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows = $db->query('SELECT id, label, timezone FROM world_clocks ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
    Http::respond(['clocks' => $rows]);
}

Http::requireCsrf();
$body = Http::jsonBody();

function isValidTimezone(string $tz): bool
{
    return in_array($tz, timezone_identifiers_list(), true);
}

if ($method === 'POST') {
    $label = trim((string) ($body['label'] ?? ''));
    $timezone = trim((string) ($body['timezone'] ?? ''));
    if ($label === '' || !isValidTimezone($timezone)) {
        Http::error('A label and a valid IANA timezone are required.');
    }
    $maxOrder = (int) $db->query('SELECT COALESCE(MAX(sort_order), -1) FROM world_clocks')->fetchColumn();
    $stmt = $db->prepare('INSERT INTO world_clocks (label, timezone, sort_order) VALUES (?, ?, ?)');
    $stmt->execute([$label, $timezone, $maxOrder + 1]);
    Http::respond(['id' => (int) $db->lastInsertId()], 201);
}

if ($method === 'PUT') {
    $id = (int) ($body['id'] ?? 0);
    if ($id <= 0) {
        Http::error('Missing id.');
    }
    if (isset($body['order']) && is_array($body['order'])) {
        $stmt = $db->prepare('UPDATE world_clocks SET sort_order = ? WHERE id = ?');
        foreach ($body['order'] as $i => $clockId) {
            $stmt->execute([$i, (int) $clockId]);
        }
        Http::respond(['ok' => true]);
    }
    $label = trim((string) ($body['label'] ?? ''));
    $timezone = trim((string) ($body['timezone'] ?? ''));
    if ($label === '' || !isValidTimezone($timezone)) {
        Http::error('A label and a valid IANA timezone are required.');
    }
    $db->prepare('UPDATE world_clocks SET label = ?, timezone = ? WHERE id = ?')->execute([$label, $timezone, $id]);
    Http::respond(['ok' => true]);
}

if ($method === 'DELETE') {
    $id = (int) ($body['id'] ?? 0);
    $db->prepare('DELETE FROM world_clocks WHERE id = ?')->execute([$id]);
    Http::respond(['ok' => true]);
}

Http::error('Method not allowed', 405);
