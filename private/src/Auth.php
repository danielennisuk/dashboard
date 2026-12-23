<?php
declare(strict_types=1);

final class Auth
{
    private static ?array $user = null;
    private static bool $started = false;
    private static bool $throttled = false;

    public static function startSession(): void
    {
        if (self::$started) {
            return;
        }
        self::$started = true;

        $secure = self::isHttps();
        session_name(DASH_SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0, // session cookie; persistence is handled by the remember-me cookie
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            // 'None' (not 'Lax') because this site is intentionally embedded
            // cross-site inside the Firefox New Tab extension's iframe.
            // CSRF protection comes from the explicit session-bound token
            // check in Csrf.php, not from the SameSite attribute.
            'samesite' => 'None',
        ]);
        session_start();

        if (self::user() === null) {
            self::tryRememberMeLogin();
        }
    }

    private static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            $dest = $_SERVER['REQUEST_URI'] ?? '/';
            header('Location: /login.php?redirect=' . urlencode($dest));
            exit;
        }
    }

    public static function user(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        if (self::$user === null) {
            $stmt = Database::get()->prepare('SELECT id, username, password_hash FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || !hash_equals(self::passwordMark($row['password_hash']), (string) ($_SESSION['password_mark'] ?? ''))) {
                // Account gone, or password changed since this session signed in.
                unset($_SESSION['user_id'], $_SESSION['password_mark']);
                return null;
            }
            self::$user = ['id' => $row['id'], 'username' => $row['username']];
        }
        return self::$user;
    }

    public static function hasAnyUser(): bool
    {
        return (int) Database::get()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    }

    public static function createUser(string $username, string $password): int
    {
        $stmt = Database::get()->prepare(
            'INSERT INTO users (username, password_hash) VALUES (?, ?)'
        );
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
        return (int) Database::get()->lastInsertId();
    }

    public static function attemptLogin(string $username, string $password, bool $remember): bool
    {
        if (!self::recordAttempt()) {
            return false;
        }

        $stmt = Database::get()->prepare('SELECT id, password_hash FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !password_verify($password, $row['password_hash'])) {
            usleep(random_int(200_000, 400_000)); // slow down brute-force / timing probes
            return false;
        }

        Database::get()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([self::clientIp()]);

        self::signIn((int) $row['id'], $row['password_hash']);

        if ($remember) {
            self::issueRememberMeCookie((int) $row['id']);
        }

        return true;
    }

    /** True when the last attemptLogin() was refused for too many failures. */
    public static function wasThrottled(): bool
    {
        return self::$throttled;
    }

    private static function clientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    /**
     * Counts this attempt before the password is checked, so that parallel
     * requests cannot slip past the limit. Success clears the count.
     */
    private static function recordAttempt(): bool
    {
        $db = Database::get();
        $db->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')
           ->execute([time() - DASH_LOGIN_WINDOW_SECONDS]);

        $count = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ?');
        $count->execute([self::clientIp()]);
        if ((int) $count->fetchColumn() >= DASH_LOGIN_MAX_FAILURES) {
            self::$throttled = true;
            return false;
        }

        $db->prepare('INSERT INTO login_attempts (ip, attempted_at) VALUES (?, ?)')
           ->execute([self::clientIp(), time()]);
        return true;
    }

    private static function passwordMark(string $passwordHash): string
    {
        return hash_hmac('sha256', $passwordHash, DASH_APP_SECRET);
    }

    private static function signIn(int $userId, string $passwordHash): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        $_SESSION['password_mark'] = self::passwordMark($passwordHash);
        self::$user = null;
    }

    /**
     * Changes the password, signs out every other session and remembered
     * device, and keeps this one signed in.
     */
    public static function changePassword(int $userId, string $newPassword): void
    {
        $db = Database::get();
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $userId]);
        $db->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$userId]);

        self::signIn($userId, $hash);
        self::issueRememberMeCookie($userId);
    }

    public static function logout(): void
    {
        if (!empty($_COOKIE[DASH_REMEMBER_COOKIE])) {
            self::forgetToken($_COOKIE[DASH_REMEMBER_COOKIE]);
        }
        setcookie(DASH_REMEMBER_COOKIE, '', ['expires' => time() - 3600, 'path' => '/', 'secure' => self::isHttps(), 'httponly' => true, 'samesite' => 'None']);

        $_SESSION = [];
        session_destroy();
    }

    private static function issueRememberMeCookie(int $userId): void
    {
        $selector = bin2hex(random_bytes(9));
        $validator = bin2hex(random_bytes(33));
        $validatorHash = hash_hmac('sha256', $validator, DASH_APP_SECRET);
        $expiresAt = time() + DASH_REMEMBER_DAYS * 86400;

        $stmt = Database::get()->prepare(
            'INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at, user_agent)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $selector,
            $validatorHash,
            date('Y-m-d H:i:s', $expiresAt),
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
        ]);

        setcookie(DASH_REMEMBER_COOKIE, $selector . ':' . $validator, [
            'expires' => $expiresAt,
            'path' => '/',
            'secure' => self::isHttps(),
            'httponly' => true,
            'samesite' => 'None',
        ]);
    }

    private static function tryRememberMeLogin(): void
    {
        $cookie = $_COOKIE[DASH_REMEMBER_COOKIE] ?? '';
        if (!$cookie || !str_contains($cookie, ':')) {
            return;
        }
        [$selector, $validator] = explode(':', $cookie, 2);

        $stmt = Database::get()->prepare(
            'SELECT id, user_id, validator_hash, expires_at FROM remember_tokens WHERE selector = ?'
        );
        $stmt->execute([$selector]);
        $token = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$token || strtotime($token['expires_at']) < time()) {
            return;
        }

        $expectedHash = hash_hmac('sha256', $validator, DASH_APP_SECRET);
        if (!hash_equals($token['validator_hash'], $expectedHash)) {
            // Validator mismatch with a known selector suggests a stolen/replayed cookie.
            // Revoke the token defensively.
            Database::get()->prepare('DELETE FROM remember_tokens WHERE id = ?')->execute([$token['id']]);
            return;
        }

        // Rotate: issue a fresh selector/validator pair and drop the old one (mitigates replay).
        Database::get()->prepare('DELETE FROM remember_tokens WHERE id = ?')->execute([$token['id']]);

        $stmt = Database::get()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$token['user_id']]);
        self::signIn((int) $token['user_id'], (string) $stmt->fetchColumn());
        self::issueRememberMeCookie((int) $token['user_id']);
    }

    private static function forgetToken(string $cookie): void
    {
        if (!str_contains($cookie, ':')) {
            return;
        }
        [$selector] = explode(':', $cookie, 2);
        Database::get()->prepare('DELETE FROM remember_tokens WHERE selector = ?')->execute([$selector]);
    }
}
