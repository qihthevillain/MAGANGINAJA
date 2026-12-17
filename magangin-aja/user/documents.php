<?php
require __DIR__ . '/_boot.php';
use App\Core\Upload;
use App\Models\User;

if (is_post()) {
    verify_csrf();
    $act = post_str('action');
    if ($act === 'upload') {
        [$cv, $err] = Upload::pdf('cv', true, 'CV');
        if ($err) back_with_errors(['cv' => $err], [], 'user/documents.php');
        Upload::deleteDocument($user['cv_file']);
        User::update((int)$user['id'], ['cv_file' => $cv[0], 'cv_original' => $cv[1], 'cv_uploaded_at' => now()]);
        flash('success', 'CV utama berhasil disimpan.');
    } elseif ($act === 'delete' && $user['cv_file']) {
        Upload::deleteDocument($user['cv_file']);
        User::update((int)$user['id'], ['cv_file' => null, 'cv_original' => null, 'cv_uploaded_at' => null]);
        flash('success', 'CV utama dihapus. Lamaran yang sudah terkirim tidak terpengaruh.');
    }
    redirect('user/documents.php');
}
$apps = App\Core\Database::all('SELECT a.id, a.cv_original, a.portfolio_original, a.extra_original, a.created_at, i.title, c.name company_name FROM applications a JOIN internships i ON i.id = a.internship_id JOIN companies c ON c.id = i.company_id WHERE a.user_id = ? ORDER BY a.id DESC', [(int)$user['id']]);
$maxPdf = (int)config('uploads.max_pdf_bytes');
page_begin(['layout' => 'user', 'active' => 'documents', 'title' => 'CV & Dokumen', 'intro' => 'Simpan <strong>CV utama</strong> (CV yang bisa dipakai ulang di banyak lamaran). Portofolio dan dokumen tambahan diunggah langsung saat melamar. Dokumen hanya bisa dilihat olehmu dan admin.']);
?>
<div class="dash-grid">
  <div class="stack">
    <div class="card"><h2 style="font-size:1.15rem" class="mb">CV utama</h2>
      <?php if ($user['cv_file']): ?>
        <div class="doc-box"><span class="icon-lg"><?= icon('file-text') ?></span><div class="grow min-0"><p class="strong truncate"><?= e($user['cv_original']) ?></p><p class="small muted">Diunggah <?= e(format_date($user['cv_uploaded_at'])) ?></p></div>
          <a class="btn btn-outline btn-sm" target="_blank" href="<?= e(url('download.php?type=cv&id=' . (int)$user['id'])) ?>"><?= icon('eye') ?> Lihat</a>
          <a class="btn btn-sm" href="<?= e(url('download.php?type=cv&id=' . (int)$user['id'] . '&dl=1')) ?>"><?= icon('download') ?></a></div>
        <form method="post" class="mt" data-confirm="Hapus CV utama? Lamaran yang sudah terkirim tidak terpengaruh." data-confirm-ok="Hapus"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><button class="btn btn-danger-outline btn-sm" type="submit"><?= icon('trash-2') ?> Hapus CV</button></form>
      <?php else: ?><?= empty_state('Belum ada CV utama', 'Simpan CV supaya bisa dipakai ulang saat melamar.', '', 'file-up') ?><?php endif; ?>
    </div>
    <div class="card"><h2 style="font-size:1.15rem" class="mb"><?= $user['cv_file'] ? 'Ganti CV' : 'Unggah CV' ?></h2>
      <form method="post" enctype="multipart/form-data" class="stack" data-once><?= csrf_field() ?><input type="hidden" name="action" value="upload">
        <div class="field"><label for="cv">File PDF (maks. <?= e(format_bytes($maxPdf)) ?>)</label><input class="input" type="file" id="cv" name="cv" accept="application/pdf,.pdf" data-max="<?= $maxPdf ?>" required><?= field_error('cv') ?></div>
        <button class="btn" type="submit"><?= icon('upload') ?> Simpan CV</button></form></div>
  </div>
  <div class="card"><h2 style="font-size:1.15rem" class="mb">Dokumen di lamaranku</h2>
    <?php if (!$apps): ?><p class="muted small">Dokumen yang kamu kirim lewat lamaran akan terdaftar di sini.</p><?php endif; ?>
    <?php foreach ($apps as $a): ?><a class="card card-flat mb" style="display:block" href="<?= e(url('user/application.php?id=' . (int)$a['id'])) ?>"><p class="strong small truncate"><?= e($a['title']) ?></p><p class="muted small"><?= e($a['company_name']) ?></p><p class="small"><?= icon('file-text') ?> CV<?= $a['portfolio_original'] ? ', portofolio' : '' ?><?= $a['extra_original'] ? ', dokumen tambahan' : '' ?></p></a><?php endforeach; ?></div>
</div>
<?php page_end();
