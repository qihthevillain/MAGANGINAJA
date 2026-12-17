<?php
// Variabel: $code (opsional), $title, $message, $detail
$code ??= http_response_code();
$title ??= 'Terjadi masalah';
$message ??= '';
$detail ??= null;
$home = function_exists('url') ? url('') : '/';
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($title) ?> — MAGANGIN AJA</title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#faf7ff;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;color:#1f1537;padding:24px}
.box{max-width:480px;background:#fff;border:1px solid #e7defb;border-radius:20px;padding:36px;text-align:center;box-shadow:0 10px 30px rgba(109,40,217,.08)}
.code{font-size:56px;font-weight:800;color:#6d28d9;line-height:1}
h1{font-size:22px;margin:12px 0 8px}p{color:#5b5075;line-height:1.6;margin:0 0 20px}
a{display:inline-block;background:#6d28d9;color:#fff;text-decoration:none;padding:12px 22px;border-radius:12px;font-weight:600}
pre{text-align:left;background:#f3eefc;padding:12px;border-radius:10px;font-size:12px;overflow:auto;white-space:pre-wrap}
</style></head><body><div class="box">
<div class="code"><?= (int)$code ?></div>
<h1><?= htmlspecialchars($title) ?></h1>
<p><?= htmlspecialchars((string)$message) ?></p>
<?php if ($detail): ?><pre><?= htmlspecialchars((string)$detail) ?></pre><?php endif; ?>
<a href="<?= htmlspecialchars($home) ?>">Kembali ke beranda</a>
</div></body></html>
