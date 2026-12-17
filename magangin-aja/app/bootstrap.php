<?php
// Dimuat di awal setiap halaman: path, autoload, config, error handler, session, dan pemeriksaan instalasi.

define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));
define('STORAGE_DIR', ROOT_DIR . '/storage');

require_once APP_DIR . '/Helpers/functions.php';
require_once APP_DIR . '/Helpers/ui.php';

spl_autoload_register(function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) return;
    $file = APP_DIR . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) require_once $file;
});

date_default_timezone_set(config('timezone', 'Asia/Jakarta'));
mb_internal_encoding('UTF-8');

// --- error handling: pengguna tidak melihat detail teknis kecuali debug dinyalakan ---
error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_DIR . '/logs/php-error.log');

set_exception_handler(function (Throwable $e): void {
    error_log('[' . date('c') . '] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (headers_sent()) { echo 'Terjadi kesalahan.'; return; }
    $code = $e instanceof PDOException ? 503 : 500;
    http_response_code($code);
    $message = $e instanceof PDOException
        ? 'Database belum bisa dihubungi. Pastikan MySQL sudah menyala di XAMPP, lalu muat ulang halaman.'
        : 'Terjadi kesalahan pada server. Coba lagi beberapa saat.';
    $detail = config('debug') ? $e->getMessage() : null;
    include ROOT_DIR . '/includes/partials/error_page.php';
});

// --- session aman ---
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime', (string)(30 * 24 * 3600));
session_name('magangin_sid');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

// Input lama & error validasi dari request sebelumnya (dibaca sekali lalu dihapus)
$GLOBALS['__old'] = $_SESSION['_old'] ?? [];
$GLOBALS['__errors'] = $_SESSION['_errors'] ?? [];
unset($_SESSION['_old'], $_SESSION['_errors']);

// Header keamanan dasar
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self'; frame-ancestors 'self'; form-action 'self'; base-uri 'self'");
if ($https) header('Strict-Transport-Security: max-age=15552000');

// Belum dipasang? Arahkan ke installer (kecuali sedang membuka installer itu sendiri).
if (!is_file(STORAGE_DIR . '/installed.lock') && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
    redirect('install.php');
}
