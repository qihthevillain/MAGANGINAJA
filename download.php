<?php
// Penyaji dokumen privat. File tidak bisa diakses langsung lewat URL; hanya lewat sini setelah cek izin.
require __DIR__ . '/app/bootstrap.php';
use App\Core\{Auth, Database as DB};

$me = Auth::user();
if (!$me) { http_response_code(401); redirect('login.php'); }

$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$name = null; $orig = 'dokumen.pdf';

if ($type === 'app') {
    $f = $_GET['f'] ?? '';
    $col = ['cv' => ['cv_file', 'cv_original'], 'portfolio' => ['portfolio_file', 'portfolio_original'], 'extra' => ['extra_file', 'extra_original']][$f] ?? null;
    if (!$col) abort(404);
    $a = DB::one('SELECT * FROM applications WHERE id = ?', [$id]);
    // Pemilik lamaran atau admin saja
    if ($a && ($me['role'] === 'admin' || (int)$a['user_id'] === (int)$me['id'])) { $name = $a[$col[0]]; $orig = $a[$col[1]] ?: $orig; }
} elseif ($type === 'cv') {
    $u = DB::one('SELECT cv_file, cv_original FROM users WHERE id = ?', [$id]);
    if ($u && ($me['role'] === 'admin' || $id === (int)$me['id'])) { $name = $u['cv_file']; $orig = $u['cv_original'] ?: $orig; }
}
if (!$name || !preg_match('/^[a-f0-9]{32}\.pdf$/', $name) || !is_file(STORAGE_DIR . '/documents/' . $name)) abort(404);

$path = STORAGE_DIR . '/documents/' . $name;
$safe = preg_replace('/[^A-Za-z0-9._ -]/', '_', $orig);
if (substr(strtolower($safe), -4) !== '.pdf') $safe .= '.pdf';
header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . (!empty($_GET['dl']) ? 'attachment' : 'inline') . '; filename="' . $safe . '"');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: sandbox");
header('Cache-Control: private, no-store');
readfile($path);
