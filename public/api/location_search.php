<?php
declare(strict_types=1);
require_once __DIR__ . '/../../private/bootstrap.php';
Auth::requireLogin();

$q = trim((string) ($_GET['q'] ?? ''));
if (strlen($q) < 2) {
    Http::respond(['results' => []]);
}

try {
    Http::respond(['results' => Weather::geocodeSearch($q)]);
} catch (Throwable $e) {
    Http::error('Location search failed', 502);
}
