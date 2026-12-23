<?php
declare(strict_types=1);
require_once __DIR__ . '/../../private/bootstrap.php';
Auth::requireLogin();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    Http::requireCsrf();
    $photo = Unsplash::cycleNext();
    Http::respond(['configured' => $photo !== null, 'photo' => $photo]);
}

$photo = Unsplash::todaysPhoto();
Http::respond(['configured' => $photo !== null, 'photo' => $photo]);
