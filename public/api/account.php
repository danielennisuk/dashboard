<?php
declare(strict_types=1);
require_once __DIR__ . '/../../private/bootstrap.php';
Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Http::error('Method not allowed', 405);
}

Http::requireCsrf();
$body = Http::jsonBody();
$current = (string) ($body['current_password'] ?? '');
$new = (string) ($body['new_password'] ?? '');

$user = Auth::user();
$db = Database::get();
$stmt = $db->prepare('SELECT password_hash FROM users WHERE id = ?');
$stmt->execute([$user['id']]);
$hash = $stmt->fetchColumn();

if (!$hash || !password_verify($current, $hash)) {
    Http::error('Current password is incorrect.', 403);
}
if (strlen($new) < 8) {
    Http::error('New password must be at least 8 characters.');
}

Auth::changePassword((int) $user['id'], $new);

Http::respond(['ok' => true]);
