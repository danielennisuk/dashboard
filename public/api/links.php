<?php
declare(strict_types=1);
require_once __DIR__ . '/../../private/bootstrap.php';
Auth::requireLogin();

$db = Database::get();

function isSafeUrl(string $url): bool
{
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    if ($scheme === 'mailto') {
        return (bool) filter_var(substr($url, 7), FILTER_VALIDATE_EMAIL);
    }
    return in_array($scheme, ['http', 'https'], true) && filter_var($url, FILTER_VALIDATE_URL) !== false;
}
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows = $db->query('SELECT id, label, url FROM links ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
    Http::respond(['links' => $rows]);
}

Http::requireCsrf();
$body = Http::jsonBody();

if ($method === 'POST') {
    $label = trim((string) ($body['label'] ?? ''));
    $url = trim((string) ($body['url'] ?? ''));
    if ($label === '' || !isSafeUrl($url)) {
        Http::error('A label and a valid URL are required.');
    }
    $maxOrder = (int) $db->query('SELECT COALESCE(MAX(sort_order), -1) FROM links')->fetchColumn();
    $stmt = $db->prepare('INSERT INTO links (label, url, sort_order) VALUES (?, ?, ?)');
    $stmt->execute([$label, $url, $maxOrder + 1]);
    Http::respond(['id' => (int) $db->lastInsertId()], 201);
}

if ($method === 'PUT') {
    $id = (int) ($body['id'] ?? 0);
    if ($id <= 0) {
        Http::error('Missing id.');
    }
    if (isset($body['order']) && is_array($body['order'])) {
        $stmt = $db->prepare('UPDATE links SET sort_order = ? WHERE id = ?');
        foreach ($body['order'] as $i => $linkId) {
            $stmt->execute([$i, (int) $linkId]);
        }
        Http::respond(['ok' => true]);
    }
    $label = trim((string) ($body['label'] ?? ''));
    $url = trim((string) ($body['url'] ?? ''));
    if ($label === '' || !isSafeUrl($url)) {
        Http::error('A label and a valid URL are required.');
    }
    $db->prepare('UPDATE links SET label = ?, url = ? WHERE id = ?')->execute([$label, $url, $id]);
    Http::respond(['ok' => true]);
}

if ($method === 'DELETE') {
    $id = (int) ($body['id'] ?? 0);
    $db->prepare('DELETE FROM links WHERE id = ?')->execute([$id]);
    Http::respond(['ok' => true]);
}

Http::error('Method not allowed', 405);
