<?php
require __DIR__ . '/_boot.php';
use App\Models\{Application, Internship};

$f = ['q' => get_str('q'), 'status' => get_str('status'), 'internship_id' => get_str('internship_id')];
if (!isset(APP_STATUS[$f['status']])) $f['status'] = '';
$counts = Application::countByStatus();
$total = Application::countAdmin($f);
$pg = paginate($total, get_page(), 12);
$rows = Application::searchAdmin($f, $pg['per_page'], $pg['offset']);
page_begin(['layout' => 'admin', 'active' => 'applicants', 'title' => 'Data Pelamar', 'intro' => 'Semua lamaran yang masuk. Cari berdasarkan nama, email, kampus, jurusan, atau lowongan; filter dengan tab status. Klik <em>Detail</em> untuk membaca CV, mengubah status, dan menjadwalkan interview.']);
?>
<div class="tabs"><a class="tab <?= $f['status'] === '' ? 'is-active' : '' ?>" href="<?= e(with_query(['status' => null, 'page' => null])) ?>">Semua <span class="count"><?= array_sum($counts) ?></span></a>
<?php foreach (APP_STATUS as $k => [$label]): ?><a class="tab <?= $f['status'] === $k ? 'is-active' : '' ?>" href="<?= e(with_query(['status' => $k, 'page' => null])) ?>"><?= e($label) ?> <span class="count"><?= $counts[$k] ?></span></a><?php endforeach; ?></div>
<form class="row wrap mb" method="get"><input type="hidden" name="status" value="<?= e($f['status']) ?>">
  <input class="input" style="max-width:340px" name="q" value="<?= e($f['q']) ?>" placeholder="Cari nama, email, kampus, jurusan, lowongan" aria-label="Cari">
  <select class="select" style="width:auto;max-width:300px" name="internship_id" data-autosubmit aria-label="Filter lowongan"><option value="">Semua lowongan</option><?php foreach (Internship::search(['status' => ''], 300, 0) as $it): ?><option value="<?= (int)$it['id'] ?>" <?= (string)$it['id'] === $f['internship_id'] ? 'selected' : '' ?>><?= e($it['title'] . ' — ' . $it['company_name']) ?></option><?php endforeach; ?></select>
  <?php if ($f['q'] || $f['internship_id'] || $f['status']): ?><a class="small" href="<?= e(url('admin/applicants.php')) ?>">Reset filter</a><?php endif; ?>
  <button class="btn btn-outline" type="submit"><?= icon('search') ?> Cari</button></form>
<?php if (!$rows): ?><div class="card"><?= empty_state('Tidak ada pelamar', 'Belum ada pelamar yang cocok dengan filter ini.', '', 'users') ?></div><?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Pelamar &amp; kampus</th><th>Lowongan</th><th>Dikirim</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $a): ?><tr><td><strong><?= e($a['user_name']) ?></strong><br><span class="muted small"><?= e($a['user_email']) ?><?= $a['user_university'] ? ' &middot; ' . e($a['user_university']) : '' ?><?= $a['user_major'] ? '<br>' . e($a['user_major']) : '' ?></span></td>
<td><?= e($a['title']) ?><br><span class="muted small"><?= e($a['company_name']) ?></span></td><td><?= e(format_date($a['created_at'], true)) ?></td><td><?= status_badge($a['status']) ?></td>
<td class="actions"><a class="btn btn-outline btn-sm" href="<?= e(url('admin/application.php?id=' . (int)$a['id'])) ?>">Detail</a></td></tr><?php endforeach; ?>
</tbody></table></div><?= pagination($pg) ?><?php endif; ?>
<?php page_end();
