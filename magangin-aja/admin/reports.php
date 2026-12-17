<?php
require __DIR__ . '/_boot.php';
use App\Core\Database as DB;
use App\Models\{Application, Activity};

if (get_str('export') === 'applications') {
    $st = get_str('status');
    $ok = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) ? $d : '';
    $flt = ['status' => isset(APP_STATUS[$st]) ? $st : '', 'internship_id' => (int)get_str('internship_id') ?: '', 'from' => $ok(get_str('from')), 'to' => $ok(get_str('to'))];
    $rows = Application::searchAdmin($flt, 100000, 0);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="pelamar-' . date('Ymd') . '.csv"');
    echo "\xEF\xBB\xBF" . implode(',', array_map('csv_cell', ['Nama', 'Email', 'Telepon', 'Universitas', 'Jurusan', 'Lowongan', 'Perusahaan', 'Status', 'Tanggal Lamar'])) . "\r\n";
    foreach ($rows as $a) echo implode(',', array_map('csv_cell', [$a['user_name'], $a['user_email'], $a['user_phone'], $a['user_university'], $a['user_major'], $a['title'], $a['company_name'], status_label($a['status']), $a['created_at']])) . "\r\n";
    Activity::log((int)$admin['id'], 'export', 'Ekspor CSV pelamar (' . count($rows) . ' baris)');
    exit;
}
$byStatus = Application::countByStatus();
$total = array_sum($byStatus);
$byCat = DB::all('SELECT i.category, COUNT(a.id) n FROM applications a JOIN internships i ON i.id = a.internship_id GROUP BY i.category ORDER BY n DESC');
$byCompany = DB::all('SELECT c.name, COUNT(a.id) n FROM applications a JOIN internships i ON i.id = a.internship_id JOIN companies c ON c.id = i.company_id GROUP BY c.name ORDER BY n DESC LIMIT 8');
$monthly = Application::monthlyCounts(6);
$maxM = max(1, ...array_column($monthly, 'n'));
$accept = $total ? round($byStatus['diterima'] / $total * 100) : 0;
$logs = Activity::latest(15);
$bar = function (array $rows, string $key, int $max): string {
    $h = '';
    foreach ($rows as $r) $h .= '<div class="hbar"><span class="truncate">' . e($r[$key]) . '</span><div class="hbar-track"><div class="hbar-fill" style="width:' . ($max ? round($r['n'] / $max * 100) : 0) . '%"></div></div><b>' . (int)$r['n'] . '</b></div>';
    return $h ?: '<p class="muted small">Belum ada data.</p>';
};
page_begin(['layout' => 'admin', 'active' => 'reports', 'title' => 'Laporan', 'intro' => 'Semua angka dihitung dari data lamaran saat ini. <strong>Tingkat diterima</strong> = jumlah Diterima ÷ total lamaran. Ekspor CSV mengikuti filter yang kamu pilih dan bisa dibuka di Excel.']);
?>
<div class="row between wrap mb"><p class="muted">Ringkasan seluruh data lamaran saat ini.</p>
  </div>
<form method="get" class="card row wrap mb" style="align-items:flex-end"><input type="hidden" name="export" value="applications">
  <div class="field"><label for="x-status">Status</label><select class="select" id="x-status" name="status"><option value="">Semua status</option><?php foreach (APP_STATUS as $k => [$l]): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="x-job">Lowongan</label><select class="select" id="x-job" name="internship_id"><option value="">Semua lowongan</option><?php foreach (App\Models\Internship::search(['status' => ''], 300, 0) as $it): ?><option value="<?= (int)$it['id'] ?>"><?= e($it['title'] . ' — ' . $it['company_name']) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="x-from">Dari tanggal</label><input class="input" type="date" id="x-from" name="from"></div>
  <div class="field"><label for="x-to">Sampai tanggal</label><input class="input" type="date" id="x-to" name="to"></div>
  <button class="btn" type="submit"><?= icon('download') ?> Ekspor CSV</button></form>
<div class="grid cols-4"><?= stat_card('Total lamaran', $total, 'briefcase', 'violet') ?><?= stat_card('Diterima', $byStatus['diterima'], 'award', 'green') ?><?= stat_card('Ditolak', $byStatus['ditolak'], 'x', 'red') ?><?= stat_card('Tingkat diterima (%)', $accept, 'trending-up', 'blue') ?></div>
<div class="grid cols-2 mt" style="align-items:start">
  <div class="card"><h2 style="font-size:1.1rem">Lamaran per bulan</h2><div class="bars"><?php foreach ($monthly as $m): ?><div class="bar-col"><span class="bar-val"><?= $m['n'] ?></span><div class="bar" style="height:<?= max(2, round($m['n'] / $maxM * 130)) ?>px"></div><span class="bar-lbl"><?= e($m['label']) ?></span></div><?php endforeach; ?></div></div>
  <div class="card"><h2 style="font-size:1.1rem">Per status</h2><div class="mt"><?php foreach (APP_STATUS as $k => [$l]): ?><div class="hbar"><span class="truncate"><?= e($l) ?></span><div class="hbar-track"><div class="hbar-fill" style="width:<?= $total ? round($byStatus[$k] / $total * 100) : 0 ?>%"></div></div><b><?= $byStatus[$k] ?></b></div><?php endforeach; ?></div></div>
  <div class="card"><h2 style="font-size:1.1rem">Per kategori</h2><div class="mt"><?= $bar($byCat, 'category', (int)($byCat[0]['n'] ?? 0)) ?></div></div>
  <div class="card"><h2 style="font-size:1.1rem">Per perusahaan (teratas)</h2><div class="mt"><?= $bar($byCompany, 'name', (int)($byCompany[0]['n'] ?? 0)) ?></div></div>
</div>
<div class="card mt"><h2 style="font-size:1.1rem" class="mb">Log aktivitas</h2>
  <?php if (!$logs): ?><p class="muted small">Belum ada aktivitas.</p><?php else: ?><div class="table-wrap"><table class="table"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th></tr></thead><tbody><?php foreach ($logs as $l): ?><tr><td class="small"><?= e(format_datetime($l['created_at'])) ?></td><td><?= e($l['user_name'] ?: 'Sistem') ?></td><td><?= e($l['detail'] ?: $l['action']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php page_end();
