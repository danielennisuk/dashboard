<?php
declare(strict_types=1);
require_once __DIR__ . '/../private/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /index.php');
    exit;
}
Csrf::requireValid();

Auth::logout();
header('Location: /login.php');
exit;
