<?php
namespace App\Core;

class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (self::$loaded) return self::$user;
        self::$loaded = true;
        $id = $_SESSION['uid'] ?? null;
        if ($id) {
            $u = Database::one('SELECT * FROM users WHERE id = ?', [(int)$id]);
            if ($u && (int)$u['is_active'] === 1) self::$user = $u;
            else { unset($_SESSION['uid']); }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function id(): int
    {
        return (int)(self::user()['id'] ?? 0);
    }

    public static function login(array $user, bool $remember): void
    {
        $life = $remember ? 30 * 86400 : 0;
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$user['id'];
        if ($remember) {
            $p = session_get_cookie_params();
            setcookie(session_name(), session_id(), ['expires' => time() + $life, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        Database::update('users', ['last_login_at' => now()], 'id = ?', [$user['id']]);
        self::$user = null;
        self::$loaded = false;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
        self::$user = null;
        self::$loaded = false;
    }

    /** Halaman khusus pengguna yang sudah login (peran 'user'). Admin diarahkan ke dashboard admin. */
    public static function requireUser(): array
    {
        $u = self::user();
        if (!$u) {
            $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? null;
            flash('info', 'Silakan masuk atau daftar dulu untuk membuka halaman ini.');
            redirect('login.php');
        }
        if ($u['role'] === 'admin') redirect('admin/index.php');
        return $u;
    }

    public static function requireAdmin(): array
    {
        $u = self::user();
        if (!$u) {
            $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? null;
            flash('info', 'Silakan masuk sebagai admin.');
            redirect('login.php');
        }
        if ($u['role'] !== 'admin') abort(403, 'Halaman ini hanya untuk admin.');
        return $u;
    }

    public static function home(array $u): string
    {
        return $u['role'] === 'admin' ? 'admin/index.php' : 'user/index.php';
    }

    // ---- pembatasan percobaan login ----
    public const MAX_ATTEMPTS = 5;
    public const WINDOW_MIN = 15;

    public static function tooManyAttempts(string $email): bool
    {
        $since = date('Y-m-d H:i:s', time() - self::WINDOW_MIN * 60);
        $n = (int)Database::value('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND created_at >= ?', [strtolower($email), $since]);
        $ip = (int)Database::value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at >= ?', [client_ip(), $since]);
        return $n >= self::MAX_ATTEMPTS || $ip >= self::MAX_ATTEMPTS * 4;
    }

    public static function recordFailure(string $email): void
    {
        Database::insert('login_attempts', ['ip' => client_ip(), 'email' => strtolower($email), 'created_at' => now()]);
    }

    public static function clearFailures(string $email): void
    {
        Database::exec('DELETE FROM login_attempts WHERE email = ?', [strtolower($email)]);
        Database::exec('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    }
}
