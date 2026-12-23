<?php
declare(strict_types=1);
require_once __DIR__ . '/../private/bootstrap.php';

if (Auth::hasAnyUser()) {
    header('Location: /login.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if ($username === '' || strlen($username) < 3) {
        $error = 'Username must be at least 3 characters.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        Auth::createUser($username, $password);
        Auth::attemptLogin($username, $password, true);
        header('Location: /index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Set up your Dashboard</title>
<link rel="stylesheet" href="<?= asset_v('/assets/css/app.css') ?>">
</head>
<body class="auth-page">
<div class="auth-card">
    <h1>Create your account</h1>
    <p class="auth-sub">This is a one-time setup. This account will control your private dashboard.</p>
    <?php if ($error): ?><p class="auth-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post">
        <?= Csrf::field() ?>
        <label>Username
            <input type="text" name="username" autocomplete="username" required minlength="3" autofocus>
        </label>
        <label>Password
            <input type="password" name="password" autocomplete="new-password" required minlength="8">
        </label>
        <label>Confirm password
            <input type="password" name="confirm" autocomplete="new-password" required minlength="8">
        </label>
        <button type="submit">Create account</button>
    </form>
</div>
</body>
</html>
