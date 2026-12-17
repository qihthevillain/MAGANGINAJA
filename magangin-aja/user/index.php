<?php
require __DIR__ . '/_boot.php';

use App\Models\{Application, Interview, Internship, Notification, User};

Notification::generateReminders((int)$user['id']);
$counts = Application::countByStatusForUser((int)$user['id']);
$total = array_sum($counts);
$inProcess = $total - $counts['diterima'] - $counts['ditolak'];
$upcoming = Interview::upcomingForUser((int)$user['id'], 3);
$recent = Application::forUser((int)$user['id'], '', 5);
$reco = Internship::recommended((int)$user['id'], $user['major'], 4);
$prof = User::completeness($user);
$activity = App\Core\Database::all('SELECT h.*, i.title FROM application_history h JOIN applications a ON a.id = h.application_id JOIN internships i ON i.id = a.internship_id WHERE a.user_id = ? ORDER BY h.id DESC LIMIT 5', [(int)$user['id']]);

page_begin(['layout' => 'user', 'active' => 'dashboard', 'title' => 'Dashboard', 'intro' => 'Ringkasan lamaran, jadwal interview, dan hal yang sebaiknya kamu kerjakan berikutnya.']);
?>
<div class="welcome">
  <div><h2>Halo, <?= e(explode(' ', $user['name'])[0]) ?>! 👋</h2><p><?= $total ? 'Kamu punya ' . $inProcess . ' lamaran yang sedang diproses.' : 'Yuk, mulai dengan melamar magang pertamamu.' ?></p></div>
  <a class="btn" href="<?= e(url('user/search.php')) ?>"><?= icon('search') ?> Cari magang</a>
</div>

<?php
$steps = [];
if ($upcoming) $steps[] = ['calendar-clock', 'Siapkan interview ' . $upcoming[0]['title'], format_datetime($upcoming[0]['scheduled_at']) . '. Cek link/alamatnya dan hadir tepat waktu.', 'Lihat jadwal', 'user/interviews.php'];
if (empty($user['cv_file'])) $steps[] = ['file-up', 'Unggah CV utama', 'Dengan CV utama tersimpan, kamu bisa melamar hanya dengan beberapa klik.', 'Unggah CV', 'user/documents.php'];
if ($prof['percent'] < 100) $steps[] = ['user', 'Lengkapi profilmu (' . $prof['percent'] . '%)', 'Belum diisi: ' . implode(', ', $prof['missing']) . '.', 'Lengkapi profil', 'user/profile.php'];
if ($counts['menunggu_review'] + $counts['sedang_ditinjau'] > 0) $steps[] = ['clock', 'Tunggu hasil review', 'Ada lamaran yang sedang ditinjau admin. Kamu akan diberi notifikasi saat statusnya berubah.', 'Lihat lamaran', 'user/applications.php'];
if ($counts['diterima'] > 0) $steps[] = ['award', 'Kamu diterima!', 'Buka detail lamaran dan baca catatan dari admin untuk langkah berikutnya.', 'Lihat lamaran', 'user/applications.php?status=diterima'];
if ($total === 0 || ($reco && count($steps) < 2)) $steps[] = ['search', $total === 0 ? 'Kirim lamaran pertamamu' : 'Coba lamar lowongan lain', $reco ? 'Ada ' . count($reco) . '+ lowongan terbuka yang cocok untukmu.' : 'Jelajahi lowongan yang tersedia.', 'Cari magang', 'user/search.php'];
$steps = array_slice($steps, 0, 3);
?>
<?php if ($steps): ?>
<div class="card next-steps mt"><h2 style="font-size:1.1rem">Langkah selanjutnya untukmu</h2>
  <div class="grid cols-3 mt"><?php foreach ($steps as [$ic, $t, $d, $btn, $to]): ?>
    <div class="next-step"><span class="stat-icon tone-violet"><?= icon($ic) ?></span><div><p class="strong"><?= e($t) ?></p><p class="small muted"><?= e($d) ?></p><a class="link-strong small" href="<?= e(url($to)) ?>"><?= e($btn) ?> <?= icon('arrow-right') ?></a></div></div>
  <?php endforeach; ?></div></div>
<?php endif; ?>

<div class="grid cols-4 mt">
  <?= stat_card('Total lamaran', $total, 'briefcase', 'violet', url('user/applications.php')) ?>
  <?= stat_card('Sedang diproses', $inProcess, 'clock', 'amber', url('user/applications.php')) ?>
  <?= stat_card('Interview terjadwal', count($upcoming), 'calendar-clock', 'blue', url('user/interviews.php')) ?>
  <?= stat_card('Diterima', $counts['diterima'], 'award', 'green', url('user/applications.php?status=diterima')) ?>
</div>

<div class="dash-grid mt">
  <div class="stack">
    <div class="card">
      <div class="card-head"><h2 style="font-size:1.15rem">Lamaran terbaru</h2><a class="link-strong small" href="<?= e(url('user/applications.php')) ?>">Lihat semua <?= icon('arrow-right') ?></a></div>
      <?php if (!$recent): ?>
        <?= empty_state('Belum ada lamaran', 'Temukan lowongan yang cocok lalu kirim lamaran pertamamu.', '<a class="btn" href="' . e(url('user/search.php')) . '">Cari magang</a>', 'briefcase') ?>
      <?php else: ?>
        <div class="stack"><?php foreach ($recent as $a): ?>
          <a class="card row-card card-flat" href="<?= e(url('user/application.php?id=' . (int)$a['id'])) ?>"><?= company_logo(['name' => $a['company_name'], 'logo' => $a['company_logo']], 'sm') ?>
            <div class="grow min-0"><h3 class="truncate"><?= e($a['title']) ?></h3><p class="muted small truncate"><?= e($a['company_name']) ?> &middot; dikirim <?= e(format_date($a['created_at'], true)) ?></p></div><?= status_badge($a['status']) ?></a>
        <?php endforeach; ?></div>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-head"><h2 style="font-size:1.15rem">Rekomendasi untukmu</h2><a class="link-strong small" href="<?= e(url('user/search.php')) ?>">Lihat lainnya <?= icon('arrow-right') ?></a></div>
      <?php if (!$reco): ?><?= empty_state('Belum ada rekomendasi', 'Belum ada lowongan terbuka yang belum kamu lamar.', '', 'sparkles') ?>
      <?php else: ?><div class="stack"><?php foreach ($reco as $r) echo internship_row($r); ?></div><?php endif; ?>
    </div>
  </div>

  <div class="stack">
    <div class="card">
      <h2 style="font-size:1.15rem">Kelengkapan profil</h2>
      <p class="stat-value mt"><?= $prof['percent'] ?>%</p>
      <div class="progress mt"><span style="width:<?= $prof['percent'] ?>%"></span></div>
      <?php if ($prof['missing']): ?><p class="muted small mt">Belum diisi: <?= e(implode(', ', $prof['missing'])) ?>.</p><a class="btn btn-outline btn-sm mt" href="<?= e(url('user/profile.php')) ?>">Lengkapi profil</a>
      <?php else: ?><p class="small mt" style="color:var(--green)"><?= icon('check-circle-2') ?> Profilmu sudah lengkap.</p><?php endif; ?>
    </div>
    <div class="card">
      <div class="card-head"><h2 style="font-size:1.15rem">Interview mendatang</h2></div>
      <?php if (!$upcoming): ?><p class="muted small">Belum ada jadwal interview.</p><?php endif; ?>
      <?php foreach ($upcoming as $iv): ?><div class="mb"><p class="strong"><?= e($iv['title']) ?></p><p class="small muted"><?= e($iv['company_name']) ?></p><p class="small"><?= icon('calendar-clock') ?> <?= e(format_datetime($iv['scheduled_at'])) ?></p></div><?php endforeach; ?>
      <?php if ($upcoming): ?><a class="link-strong small" href="<?= e(url('user/interviews.php')) ?>">Detail jadwal <?= icon('arrow-right') ?></a><?php endif; ?>
    </div>
    <div class="card">
      <h2 style="font-size:1.15rem" class="mb">Aktivitas terbaru</h2>
      <?php if (!$activity): ?><p class="muted small">Aktivitas lamaranmu akan tampil di sini.</p><?php else: ?>
      <div class="timeline"><?php foreach ($activity as $h): ?><div class="tl-item"><p class="small strong"><?= e($h['title']) ?></p><p class="small"><?= e(status_label($h['status'])) ?></p><p class="small muted"><?= e(time_ago($h['created_at'])) ?></p></div><?php endforeach; ?></div><?php endif; ?>
    </div>
  </div>
</div>
<?php page_end();
