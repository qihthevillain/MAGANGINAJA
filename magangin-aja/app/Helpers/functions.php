<?php
// Fungsi bantu umum: config, URL, redirect, flash, CSRF, tanggal, dll.

function config(string $key, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require ROOT_DIR . '/config/config.php';
        $local = ROOT_DIR . '/config/config.local.php';
        if (is_file($local)) $cfg = array_replace_recursive($cfg, require $local);
    }
    $v = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($v) || !array_key_exists($part, $v)) return $default;
        $v = $v[$part];
    }
    return $v;
}

/** Escape output HTML (wajib untuk semua data pengguna yang ditampilkan: mencegah XSS). */
function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Alamat dasar project, mis. "/magangin-aja" (kosong jika di root). Dideteksi dari lokasi file yang sedang berjalan. */
function base_path(): string
{
    static $base = null;
    if ($base !== null) return $base;
    $configured = config('base_url');
    if (is_string($configured) && $configured !== '') return $base = rtrim($configured, '/');

    $scriptFile = str_replace('\\', '/', (string)(realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? '')));
    $root = str_replace('\\', '/', (string)(realpath(ROOT_DIR) ?: ROOT_DIR));
    $name = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    if ($scriptFile !== '' && strncasecmp($scriptFile, $root, strlen($root)) === 0) {
        $rel = ltrim(substr($scriptFile, strlen($root)), '/');      // mis. "user/dashboard.php"
        if ($rel !== '' && strcasecmp(substr($name, -strlen($rel)), $rel) === 0) {
            return $base = rtrim(substr($name, 0, -strlen($rel)), '/');
        }
    }
    return $base = rtrim(str_replace('\\', '/', dirname($name)), '/');
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $to): void
{
    $target = (preg_match('#^(https?:)?//#', $to)) ? $to : (($to !== '' && $to[0] === '/') ? $to : url($to));
    header('Location: ' . $target);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function abort(int $code, string $message = ''): void
{
    http_response_code($code);
    $title = [403 => 'Akses ditolak', 404 => 'Halaman tidak ditemukan', 405 => 'Metode tidak diizinkan'][$code] ?? 'Terjadi masalah';
    $detail = null;
    include ROOT_DIR . '/includes/partials/error_page.php';
    exit;
}

// ---------- flash & input lama ----------
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

/** Simpan input + error validasi lalu kembali ke halaman form (pola Post/Redirect/Get). */
function back_with_errors(array $errors, array $old = [], ?string $to = null): void
{
    $_SESSION['_errors'] = $errors;
    unset($old['password'], $old['confirm_password'], $old['current_password'], $old['new_password']);
    $_SESSION['_old'] = $old;
    redirect($to ?? current_path());
}

function old(string $key, $default = '')
{
    return $GLOBALS['__old'][$key] ?? $default;
}

function error_for(string $key): ?string
{
    return $GLOBALS['__errors'][$key] ?? null;
}

function current_path(): string
{
    return $_SERVER['REQUEST_URI'] ?? url('');
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Wajib dipanggil di awal setiap handler POST. Menolak request tanpa token yang benar. */
function verify_csrf(): void
{
    $sent = $_POST['_csrf'] ?? '';
    $real = $_SESSION['_csrf'] ?? '';
    if (!is_string($sent) || $sent === '' || $real === '' || !hash_equals($real, $sent)) {
        abort(403, 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

// ---------- tanggal & teks ----------
function today(int $offsetDays = 0): string
{
    return date('Y-m-d', strtotime(($offsetDays >= 0 ? '+' : '') . $offsetDays . ' days'));
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function days_between(string $from, string $to): int
{
    return (int)round((strtotime($to . ' 00:00:00') - strtotime($from . ' 00:00:00')) / 86400);
}

const BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function format_date(?string $ymd, bool $short = false): string
{
    if (!$ymd) return '-';
    $t = strtotime(substr($ymd, 0, 10));
    if (!$t) return '-';
    $m = BULAN[(int)date('n', $t)];
    return date('j', $t) . ' ' . ($short ? mb_substr($m, 0, 3) : $m) . ' ' . date('Y', $t);
}

function format_datetime(?string $dt): string
{
    if (!$dt) return '-';
    return format_date($dt) . ', ' . date('H.i', strtotime($dt)) . ' WIB';
}

function time_ago(string $dt): string
{
    $diff = time() - strtotime($dt);
    if ($diff < 60) return 'baru saja';
    if ($diff < 3600) return floor($diff / 60) . ' menit lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
    if ($diff < 7 * 86400) return floor($diff / 86400) . ' hari lalu';
    return format_date($dt, true);
}

function deadline_text(int $daysLeft): string
{
    if ($daysLeft < 0) return 'Pendaftaran ditutup';
    if ($daysLeft === 0) return 'Hari terakhir';
    return $daysLeft . ' hari lagi';
}

function initials(string $name): string
{
    $words = preg_split('/\s+/', trim(preg_replace('/\(.*?\)/', '', $name)), -1, PREG_SPLIT_NO_EMPTY);
    return mb_strtoupper(mb_substr($words[0] ?? '?', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
}

function lines_to_list(?string $text): array
{
    if (!$text) return [];
    return array_values(array_filter(array_map('trim', preg_split('/\R/', $text))));
}

function format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    return max(1, (int)round($bytes / 1024)) . ' KB';
}

// ---------- query string & pagination ----------
/** URL halaman ini dengan sebagian parameter GET diganti (null = hapus). */
function with_query(array $overrides): string
{
    $q = array_merge($_GET, $overrides);
    foreach ($q as $k => $v) if ($v === null || $v === '') unset($q[$k]);
    $path = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
    return $path . ($q ? '?' . http_build_query($q) : '');
}

function get_str(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function get_page(): int
{
    return max(1, (int)($_GET['page'] ?? 1));
}

function paginate(int $total, int $page, int $perPage): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => $pages, 'offset' => ($page - 1) * $perPage];
}

function post_str(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** Terima tujuan redirect hanya jika berupa path relatif di dalam situs ini (cegah open redirect). */
function safe_next(?string $n): ?string
{
    if (!$n) return null;
    $base = base_path();
    if ($base !== '' && strpos($n, $base . '/') === 0) $n = substr($n, strlen($base) + 1);
    $n = ltrim($n, '/');
    if (!preg_match('#^[A-Za-z0-9_\-/.]+(\?[A-Za-z0-9_=&%\-.]*)?$#', $n) || strpos($n, '..') !== false) return null;
    return $n;
}
