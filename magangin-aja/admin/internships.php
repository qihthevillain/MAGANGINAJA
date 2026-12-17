<?php
require __DIR__ . '/_boot.php';
use App\Models\{Internship, Company, Activity};

if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $i = Internship::find($id);
    if ($i) {
        switch (post_str('action')) {
            case 'activate': Internship::setStatus($id, 'active'); flash('success', 'Lowongan diaktifkan.'); break;
            case 'deactivate': Internship::setStatus($id, 'inactive'); flash('success', 'Lowongan dinonaktifkan (tidak tampil publik).'); break;
            case 'archive': Internship::setStatus($id, 'archived'); flash('success', 'Lowongan diarsipkan.'); break;
            case 'delete':
                if (Internship::applicantCount($id) > 0) flash('error', 'Lowongan sudah punya pelamar, tidak bisa dihapus. Arsipkan saja.');
                else { Internship::delete($id); Activity::log((int)$admin['id'], 'internship', 'Hapus lowongan: ' . $i['title']); flash('success', 'Lowongan dihapus.'); }
        }
    }
    redirect('admin/internships.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}
$f = ['q' => get_str('q'), 'status' => get_str('status'), 'company_id' => get_str('company_id')];
if (!isset(Internship::STATUSES[$f['status']])) $f['status'] = '';
$total = Internship::count($f);
$pg = paginate($total, get_page(), 10);
$rows = Internship::search($f, $pg['per_page'], $pg['offset']);
page_begin(['layout' => 'admin', 'active' => 'internships', 'title' => 'Manajemen Lowongan', 'intro' => '<strong>Aktif</strong> = tampil di publik dan bisa dilamar. <strong>Nonaktif</strong> = disembunyikan sementara. <strong>Diarsipkan</strong> = selesai/lama; data dan pelamar tetap tersimpan. Lowongan yang sudah punya pelamar tidak bisa dihapus, hanya diarsipkan.']);
?>
<form class="row wrap mb" method="get">
  <input class="input" style="max-width:300px" name="q" value="<?= e($f['q']) ?>" placeholder="Cari judul / perusahaan" aria-label="Cari">
  <select class="select" style="width:auto" name="status" data-autosubmit aria-label="Status"><option value="">Semua status</option><?= select_options(Internship::STATUSES, $f['status'], true) ?></select>
  <select class="select" style="width:auto" name="company_id" data-autosubmit aria-label="Perusahaan"><option value="">Semua perusahaan</option><?php foreach (Company::options() as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (string)$c['id'] === $f['company_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <button class="btn btn-outline" type="submit"><?= icon('search') ?> Cari</button>
  <a class="btn" style="margin-left:auto" href="<?= e(url('admin/internship_form.php')) ?>"><?= icon('plus') ?> Tambah lowongan</a>
</form>
<?php if (!$rows): ?><div class="card"><?= empty_state('Tidak ada lowongan', 'Tambahkan lowongan pertama atau ubah filter.', '<a class="btn" href="' . e(url('admin/internship_form.php')) . '">Tambah lowongan</a>', 'briefcase') ?></div><?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Lowongan</th><th>Lokasi</th><th>Deadline</th><th>Pelamar</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): $n = Internship::applicantCount((int)$r['id']); ?>
<tr><td><strong><?= e($r['title']) ?></strong><br><span class="muted small"><?= e($r['company_name']) ?> &middot; <?= e($r['category']) ?></span></td><td><?= e($r['location']) ?><br><?= work_type_badge($r['work_type']) ?></td>
<td><?= e(format_date($r['deadline'], true)) ?><br><span class="small <?= $r['deadline'] < today() ? 'muted' : '' ?>"><?= e(deadline_text(days_between(today(), $r['deadline']))) ?></span></td>
<td><a href="<?= e(url('admin/applicants.php?internship_id=' . (int)$r['id'])) ?>"><?= $n ?></a></td><td><?= internship_status_badge($r['status']) ?></td>
<td class="actions">
  <a class="btn btn-outline btn-sm" href="<?= e(url('admin/internship_form.php?id=' . (int)$r['id'])) ?>"><?= icon('pencil') ?> Edit</a>
  <?php foreach ([['active' !== $r['status'] ? 'activate' : 'deactivate', $r['status'] !== 'active' ? 'Aktifkan' : 'Nonaktifkan', null], ['archive', 'Arsipkan', null]] as [$act, $lbl]): if ($act === 'archive' && $r['status'] === 'archived') continue; ?>
  <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="<?= $act ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= $lbl ?></button></form><?php endforeach; ?>
  <form method="post" style="display:inline" data-confirm="Hapus lowongan &quot;<?= e($r['title']) ?>&quot;? Tindakan ini tidak bisa dibatalkan." data-confirm-ok="Hapus"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-danger-outline btn-sm" type="submit" aria-label="Hapus"><?= icon('trash-2') ?></button></form>
</td></tr><?php endforeach; ?></tbody></table></div><?= pagination($pg) ?><?php endif; ?>
<?php page_end();
