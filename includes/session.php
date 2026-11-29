<?php
require_once __DIR__ . '/../configs/Database.php';
class Session
{
    private static bool $checked = false;

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_lifetime' => 0, 'cookie_httponly' => true,
                'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'cookie_samesite' => 'Lax', 'use_strict_mode' => true, 'use_only_cookies' => true,
            ]);
        }
    }

    public static function login(array $user): void
    {
        self::start();
        session_regenerate_id(true);
        $_SESSION = [];
        self::setUser($user);
        self::$checked = true;
    }

    private static function setUser(array $user): void
    {
        $_SESSION['user'] = [
            'user_id' => (int) $user['id'], 'username' => $user['username'],
            'email' => $user['email'], 'profile_image' => $user['profile_image'] ?? null,
            'is_admin' => (bool) $user['isAdmin'],
        ];
    }

    public static function isLoggedIn(): bool
    {
        self::start();
        if (empty($_SESSION['user']['user_id'])) {
            unset($_SESSION['user']);
            return false;
        }
        if (!self::$checked) {
            // Recheck activation and roles on each request, including existing sessions.
            $db = new class extends Database {
                public function user(int $id) {
                    $stmt = $this->conn->prepare('SELECT id, username, email, profile_image, isAdmin, isActive FROM users WHERE id = ?');
                    $stmt->execute([$id]);
                    return $stmt->fetch();
                }
            };
            $user = $db->user((int) $_SESSION['user']['user_id']);
            if (!$user || !(bool) $user['isActive']) {
                self::logOut();
                return false;
            }
            self::setUser($user);
            self::$checked = true;
        }
        return true;
    }

    public static function isAdmin(): bool
    {
        return self::isLoggedIn() && !empty($_SESSION['user']['is_admin']);
    }

    public static function logOut(): void
    {
        self::start();
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 42000,
            'path' => $params['path'], 'domain' => $params['domain'],
            'secure' => $params['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
        self::$checked = false;
    }

    public static function currentUser(): ?int
    {
        self::start();
        return isset($_SESSION['user']['user_id']) ? (int) $_SESSION['user']['user_id'] : null;
    }

    public static function csrfToken(): string
    {
        self::start();
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    public static function validCsrf($token): bool
    {
        self::start();
        return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
