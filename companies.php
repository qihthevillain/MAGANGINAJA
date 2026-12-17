<?php
require __DIR__ . '/_boot.php';
use App\Core\Upload;
use App\Models\{Company, Activity};

if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $c = Company::find($id);
    if ($c && post_str('action') === 'delete') {
        if (Company::jobCount($id) > 0) flash('error', 'Perusahaan masih punya lowongan. Hapus/pindahkan lowongannya dulu.');
        else { Upload::deleteImage($c['logo'], 'logos'); Company::delete($id); Activity::log((int)$admin['id'], 'company', 'Hapus perusahaan: ' . $c['name']); flash('success', 'Perusahaan dihapus.'); }
    }
    redirect('admin/companies.php');
}
$q = get_str('q');
$total = Company::count($q);
$pg = paginate($total, get_page(), 10);
$rows = Company::search($q, $pg['per_page'], $pg['offset']);
page_begin(['layout' => 'admin', 'active' => 'companies', 'title' => 'Data Perusahaan', 'intro' => 'Perusahaan adalah pemilik lowongan. Tambahkan perusahaan dulu sebelum membuat lowongan. Perusahaan yang masih punya lowongan tidak bisa dihapus.']);
?>
<form class="row wrap mb" method="get"><input class="input" style="max-width:320px" name="q" value="<?= e($q) ?>" placeholder="Cari nama, industri, lokasi" aria-label="Cari"><button class="btn btn-outline" type="submit"><?= icon('search') ?> Cari</button><a class="btn" style="margin-left:auto" href="<?= e(url('admin/company_form.php')) ?>"><?= icon('plus') ?> Tambah perusahaan</a></form>
<?php if (!$rows): ?><div class="card"><?= empty_state('Belum ada perusahaan', '', '<a class="btn" href="' . e(url('admin/company_form.php')) . '">Tambah perusahaan</a>', 'building-2') ?></div><?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Perusahaan</th><th>Industri</th><th>Lokasi</th><th>Lowongan</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><div class="row"><?= company_logo($r, 'sm') ?><strong><?= e($r['name']) ?></strong></div></td><td><?= e($r['industry'] ?: '-') ?></td><td><?= e($r['location'] ?: '-') ?></td><td><a href="<?= e(url('admin/internships.php?company_id=' . (int)$r['id'])) ?>"><?= (int)$r['job_count'] ?></a></td>
<td class="actions"><a class="btn btn-outline btn-sm" href="<?= e(url('admin/company_form.php?id=' . (int)$r['id'])) ?>"><?= icon('pencil') ?> Edit</a>
<form method="post" style="display:inline" data-confirm="Hapus perusahaan &quot;<?= e($r['name']) ?>&quot; beserta logonya? Tindakan ini tidak bisa dibatalkan." data-confirm-ok="Hapus"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-danger-outline btn-sm" type="submit" aria-label="Hapus"><?= icon('trash-2') ?></button></form></td></tr><?php endforeach; ?>
</tbody></table></div><?= pagination($pg) ?><?php endif; ?>
<?php page_end();
