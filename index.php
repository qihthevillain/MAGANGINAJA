<?php
require __DIR__ . '/_boot.php';
use App\Core\Database as DB;
use App\Models\{Application, Interview, Activity};

$byStatus = Application::countByStatus();
$totalApps = array_sum($byStatus);
$stats = [
    ['Total pelamar', $totalApps, 'users', 'violet', url('admin/applicants.php')],
    ['Menunggu review', $byStatus['menunggu_review'], 'clock', 'amber', url('admin/applicants.php?status=menunggu_review')],
    ['Lowongan aktif', (int)DB::value("SELECT COUNT(*) FROM internships WHERE status='active' AND deadline >= ?", [today()]), 'briefcase', 'blue', url('admin/internships.php')],
    ['Perusahaan', (int)DB::value('SELECT COUNT(*) FROM companies'), 'building-2', 'cyan', url('admin/companies.php')],
    ['Pengguna', (int)DB::value("SELECT COUNT(*) FROM users WHERE role='user'"), 'user-round', 'green', url('admin/users.php')],
    ['Interview mendatang', Interview::upcomingCount(), 'calendar-clock', 'violet', url('admin/interviews.php')],
    ['Diterima', $byStatus['diterima'], 'award', 'green', url('admin/applicants.php?status=diterima')],
    ['Ditolak', $byStatus['ditolak'], 'x', 'red', url('admin/applicants.php?status=ditolak')],
];
$monthly = Application::monthlyCounts(6);
$maxM = max(1, ...array_column($monthly, 'n'));
$recent = Application::recent(6);
$top = Application::topInternships(5);
$logs = Activity::latest(6);
page_begin(['layout' => 'admin', 'active' => 'dashboard', 'title' => 'Dashboard Admin', 'intro' => 'Ringkasan seluruh platform, dihitung langsung dari database. <strong>Lowongan aktif</strong> = berstatus Aktif dan belum lewat batas pendaftaran. <strong>Menunggu review</strong> = lamaran baru yang belum kamu proses. Mulai dari kartu “Menunggu review” untuk pekerjaan utama harian.']);
?>
<?php $notReady = array_filter(readiness_checks(), fn($c) => !$c[1]); if ($notReady): ?>
<div class="alert alert-info"><?= icon('info') ?><span><strong>Sebelum situs dibuka untuk umum:</strong> <?= e(implode('; ', array_column($notReady, 0))) ?>. <a href="<?= e(url('admin/settings.php')) ?>">Lihat detail di Pengaturan</a>.</span></div><?php endif; ?>
<div class="grid cols-4"><?php foreach ($stats as $s) echo stat_card($s[0], $s[1], $s[2], $s[3], $s[4]); ?></div>
<div class="dash-grid mt">
  <div class="stack">
    <div class="card"><h2 style="font-size:1.1rem">Lamaran 6 bulan terakhir</h2>
      <div class="bars"><?php foreach ($monthly as $m): ?><div class="bar-col"><span class="bar-val"><?= $m['n'] ?></span><div class="bar" style="height:<?= max(2, round($m['n'] / $maxM * 130)) ?>px"></div><span class="bar-lbl"><?= e($m['label']) ?></span></div><?php endforeach; ?></div></div>
    <div class="card"><div class="card-head"><h2 style="font-size:1.1rem">Pelamar terbaru</h2><a class="link-strong small" href="<?= e(url('admin/applicants.php')) ?>">Lihat semua <?= icon('arrow-right') ?></a></div>
      <?php if (!$recent): ?><?= empty_state('Belum ada pelamar', 'Pelamar akan tampil di sini setelah ada yang melamar.', '', 'users') ?><?php else: ?>
      <div class="table-wrap"><table class="table"><thead><tr><th>Pelamar</th><th>Lowongan</th><th>Status</th><th></th></tr></thead><tbody>
        <?php foreach ($recent as $a): ?><tr><td><strong><?= e($a['user_name']) ?></strong><br><span class="muted small"><?= e($a['user_university'] ?: '-') ?></span></td><td><?= e($a['title']) ?><br><span class="muted small"><?= e($a['company_name']) ?></span></td><td><?= status_badge($a['status']) ?></td><td class="actions"><a class="btn btn-outline btn-sm" href="<?= e(url('admin/application.php?id=' . (int)$a['id'])) ?>">Detail</a></td></tr><?php endforeach; ?>
      </tbody></table></div><?php endif; ?></div>
  </div>
  <div class="stack">
    <div class="card"><h2 style="font-size:1.1rem">Status lamaran</h2><div class="mt">
      <?php foreach (APP_STATUS as $k => [$label]): $n = $byStatus[$k]; ?><div class="hbar"><span class="truncate"><?= e($label) ?></span><div class="hbar-track"><div class="hbar-fill" style="width:<?= $totalApps ? round($n / $totalApps * 100) : 0 ?>%"></div></div><b><?= $n ?></b></div><?php endforeach; ?></div></div>
    <div class="card"><h2 style="font-size:1.1rem">Lowongan terpopuler</h2>
      <?php if (!$top): ?><p class="muted small mt">Belum ada data.</p><?php endif; ?>
      <ol class="stack mt"><?php foreach ($top as $t): ?><li class="row between"><span class="truncate"><a href="<?= e(url('admin/applicants.php?internship_id=' . (int)$t['id'])) ?>"><?= e($t['title']) ?></a><br><span class="muted small"><?= e($t['company_name']) ?></span></span><span class="badge badge-violet"><?= (int)$t['n'] ?> pelamar</span></li><?php endforeach; ?></ol></div>
    <div class="card"><h2 style="font-size:1.1rem" class="mb">Aktivitas terakhir</h2>
      <?php if (!$logs): ?><p class="muted small">Belum ada aktivitas.</p><?php endif; ?>
      <div class="timeline"><?php foreach ($logs as $l): ?><div class="tl-item"><p class="small"><?= e($l['user_name'] ?: 'Sistem') ?>: <?= e($l['detail'] ?: $l['action']) ?></p><p class="small muted"><?= e(time_ago($l['created_at'])) ?></p></div><?php endforeach; ?></div></div>
  </div>
</div>
<?php page_end();
