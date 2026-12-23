<?php
declare(strict_types=1);
require_once __DIR__ . '/../private/bootstrap.php';

if (!Auth::hasAnyUser()) {
    header('Location: /setup.php');
    exit;
}
if (Auth::check()) {
    header('Location: /index.php');
    exit;
}

$error = null;
$redirect = $_GET['redirect'] ?? $_POST['redirect'] ?? '/index.php';
if (!is_string($redirect) || !preg_match('#^/(?!/)[^\\\\\x00-\x20]*$#D', $redirect)) {
    $redirect = '/index.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (Auth::attemptLogin($username, $password, true)) {
        header('Location: ' . $redirect);
        exit;
    }
    $error = Auth::wasThrottled()
        ? 'Too many failed attempts. Please wait 15 minutes and try again.'
        : 'Incorrect username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign in — Dashboard</title>
<link rel="stylesheet" href="<?= asset_v('/assets/css/app.css') ?>">
</head>
<body class="auth-page">
<div class="auth-card">
    <h1>Welcome back</h1>
    <?php if ($error): ?><p class="auth-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post">
        <?= Csrf::field() ?>
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
        <label>Username
            <input type="text" name="username" autocomplete="username" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button type="submit">Sign in</button>
    </form>
    <p class="auth-note">You'll stay signed in on this device.</p>
</div>
</body>
</html>
