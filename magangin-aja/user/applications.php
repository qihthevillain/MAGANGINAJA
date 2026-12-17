<?php
require __DIR__ . '/_boot.php';
use App\Models\Application;

$status = get_str('status');
if (!isset(APP_STATUS[$status])) $status = '';
$counts = Application::countByStatusForUser((int)$user['id']);
$total = Application::countForUser((int)$user['id'], $status);
$pg = paginate($total, get_page(), 10);
$apps = Application::forUser((int)$user['id'], $status, $pg['per_page'], $pg['offset']);

page_begin(['layout' => 'user', 'active' => 'applications', 'title' => 'Lamaran Saya', 'intro' => 'Semua lamaran yang pernah kamu kirim. Klik sebuah lamaran untuk melihat tahap seleksi, arti status, dan langkah yang perlu kamu lakukan.']);
?>
<div class="tabs">
  <a class="tab <?= $status === '' ? 'is-active' : '' ?>" href="<?= e(with_query(['status' => null, 'page' => null])) ?>">Semua <span class="count"><?= array_sum($counts) ?></span></a>
  <?php foreach (APP_STATUS as $k => [$label]): if (!$counts[$k] && $status !== $k) continue; ?>
    <a class="tab <?= $status === $k ? 'is-active' : '' ?>" href="<?= e(with_query(['status' => $k, 'page' => null])) ?>"><?= e($label) ?> <span class="count"><?= $counts[$k] ?></span></a>
  <?php endforeach; ?>
</div>
<?php if (!$apps): ?>
  <div class="card"><?= empty_state($status ? 'Tidak ada lamaran dengan status ini' : 'Belum ada lamaran', $status ? '' : 'Lamaran yang kamu kirim akan muncul di sini beserta statusnya.', '<a class="btn" href="' . e(url('user/search.php')) . '">Cari magang</a>', 'briefcase') ?></div>
<?php else: ?>
  <div class="stack"><?php foreach ($apps as $a): ?>
    <a class="card row-card" href="<?= e(url('user/application.php?id=' . (int)$a['id'])) ?>"><?= company_logo(['name' => $a['company_name'], 'logo' => $a['company_logo']], 'md') ?>
      <div class="grow min-0"><h3 class="truncate"><?= e($a['title']) ?></h3><p class="muted small truncate"><?= e($a['company_name']) ?> &middot; <?= e($a['location']) ?></p><p class="muted small">Dikirim <?= e(format_date($a['created_at'])) ?></p></div>
      <div class="row-side" style="display:flex"><?= status_badge($a['status']) ?></div><?= icon('chevron-right', 'muted') ?></a>
  <?php endforeach; ?></div>
  <?= pagination($pg) ?>
<?php endif; ?>
<?php page_end();
