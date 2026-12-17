<?php
require __DIR__ . '/_boot.php';
use App\Models\Application;

$cols = ['menunggu_review', 'sedang_ditinjau', 'lolos_administrasi', 'interview_dijadwalkan', 'proses_seleksi'];
$final = ['diterima', 'ditolak'];
$iid = get_str('internship_id');
$data = [];
foreach (array_merge($cols, $final) as $s) $data[$s] = Application::searchAdmin(['status' => $s, 'internship_id' => $iid], 30, 0);
$internships = App\Models\Internship::search(['status' => ''], 200, 0);
page_begin(['layout' => 'admin', 'active' => 'selection', 'title' => 'Manajemen Seleksi', 'intro' => 'Tampilan per tahap. Kolom dibaca dari kiri ke kanan: <strong>Menunggu Review</strong> (baru masuk) → <strong>Sedang Ditinjau</strong> (sedang dibaca) → <strong>Lolos Administrasi</strong> (berkas memenuhi syarat) → <strong>Interview Dijadwalkan</strong> → <strong>Proses Seleksi</strong> (tahap lanjutan) → <strong>Diterima / Ditolak</strong>.']);
$card = fn($a) => '<a class="pipe-card" href="' . e(url('admin/application.php?id=' . (int)$a['id'])) . '"><strong class="truncate" style="display:block">' . e($a['user_name']) . '</strong><span class="muted truncate" style="display:block">' . e($a['title']) . '</span><span class="muted">' . e(($a['user_university'] ?: '-') . ' · ' . format_date($a['created_at'], true)) . '</span></a>';
?>
<form class="row wrap mb" method="get"><label class="small muted" for="internship_id">Filter lowongan</label>
  <select class="select" style="width:auto;max-width:360px" id="internship_id" name="internship_id" data-autosubmit><option value="">Semua lowongan</option><?php foreach ($internships as $it): ?><option value="<?= (int)$it['id'] ?>" <?= (string)$it['id'] === $iid ? 'selected' : '' ?>><?= e($it['title'] . ' — ' . $it['company_name']) ?></option><?php endforeach; ?></select></form>
<p class="muted small mb">Klik kartu pelamar untuk mengubah status atau menjadwalkan interview.</p>
<div class="pipeline"><?php foreach ($cols as $s): ?><div class="pipe-col"><h3><span><?= e(status_label($s)) ?></span><span class="badge badge-violet"><?= count($data[$s]) ?></span></h3>
  <?php if (!$data[$s]): ?><p class="muted small">Kosong</p><?php endif; foreach ($data[$s] as $a) echo $card($a); ?></div><?php endforeach; ?></div>
<div class="grid cols-2 mt"><?php foreach ($final as $s): ?><div class="pipe-col"><h3><span><?= e(status_label($s)) ?></span><span class="badge badge-<?= $s === 'diterima' ? 'green' : 'red' ?>"><?= count($data[$s]) ?></span></h3>
  <?php if (!$data[$s]): ?><p class="muted small">Kosong</p><?php endif; foreach ($data[$s] as $a) echo $card($a); ?></div><?php endforeach; ?></div>
<?php page_end();
