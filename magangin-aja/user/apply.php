<?php
require __DIR__ . '/_boot.php';

use App\Core\{Upload, Validator};
use App\Models\{Internship, Application};

$i = Internship::find((int)($_GET['id'] ?? ($_POST['id'] ?? 0)));
if (!$i || $i['status'] !== 'active') abort(404);
$self = 'user/apply.php?id=' . (int)$i['id'];

if ($existing = Application::existing((int)$user['id'], (int)$i['id'])) {
    flash('info', 'Kamu sudah pernah melamar lowongan ini.');
    redirect('user/application.php?id=' . (int)$existing['id']);
}
if (!Internship::isOpen($i)) { flash('error', 'Pendaftaran untuk lowongan ini sudah ditutup.'); redirect('internship.php?id=' . (int)$i['id']); }

$hasProfileCv = !empty($user['cv_file']) && is_file(STORAGE_DIR . '/documents/' . $user['cv_file']);

if (is_post()) {
    verify_csrf();
    $d = ['motivation' => post_str('motivation'), 'cv_source' => post_str('cv_source', 'upload')];
    $v = new Validator($d);
    $v->max('motivation', 'Motivasi', 1500);
    $errors = $v->errors;
    $stored = [];   // file yang baru disimpan (untuk dibersihkan bila gagal)

    $cv = null;
    if ($d['cv_source'] === 'profile' && $hasProfileCv) {
        $copy = bin2hex(random_bytes(16)) . '.pdf';
        if (copy(STORAGE_DIR . '/documents/' . $user['cv_file'], STORAGE_DIR . '/documents/' . $copy)) { $cv = [$copy, $user['cv_original'] ?: 'CV.pdf']; $stored[] = $copy; }
        else $errors['cv'] = 'CV utama gagal dipakai, silakan unggah ulang.';
    } else {
        [$cv, $err] = Upload::pdf('cv', true, 'CV');
        if ($err) $errors['cv'] = $err; elseif ($cv) $stored[] = $cv[0];
    }
    [$portfolio, $err] = Upload::pdf('portfolio', false, 'Portofolio');
    if ($err) $errors['portfolio'] = $err; elseif ($portfolio) $stored[] = $portfolio[0];
    [$extra, $err] = Upload::pdf('extra', false, 'Dokumen tambahan');
    if ($err) $errors['extra'] = $err; elseif ($extra) $stored[] = $extra[0];

    if ($errors) { foreach ($stored as $s) Upload::deleteDocument($s); back_with_errors($errors, $d, $self); }

    try {
        $id = Application::submit($user, $i, $d['motivation'], $cv, $portfolio, $extra);
    } catch (PDOException $e) {
        foreach ($stored as $s) Upload::deleteDocument($s);
        $dup = Application::existing((int)$user['id'], (int)$i['id']);
        if ($dup) { flash('info', 'Kamu sudah pernah melamar lowongan ini.'); redirect('user/application.php?id=' . (int)$dup['id']); }
        throw $e;
    }
    redirect('user/application.php?id=' . $id . '&baru=1');
}

page_begin(['layout' => 'user', 'active' => 'search', 'title' => 'Lamar Magang']);
$maxPdf = (int)config('uploads.max_pdf_bytes');
?>
<p class="breadcrumb"><a href="<?= e(url('internship.php?id=' . (int)$i['id'])) ?>"><?= e($i['title']) ?></a> / Kirim lamaran</p>
<div class="dash-grid">
  <form class="card stack" method="post" enctype="multipart/form-data" data-once novalidate data-confirm="Kirim lamaran untuk <?= e($i['title']) ?> di <?= e($i['company_name']) ?>? Lamaran yang sudah dikirim tidak bisa diubah." data-confirm-ok="Ya, kirim lamaran" data-confirm-primary="1">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
    <h2>Kirim lamaran</h2>
    <?= page_intro('Isi formulir ini sekali; lamaran <strong>tidak bisa diubah</strong> setelah dikirim. Periksa lagi file dan motivasimu. Tanda <span style="color:var(--red)">*</span> = wajib.') ?>
    <div class="field">
      <span class="label">CV (PDF, maks. <?= e(format_bytes($maxPdf)) ?>) <span style="color:var(--red)">*</span></span>
      <span class="hint">CV = riwayat pendidikan, pengalaman, dan keahlianmu. Ini dokumen utama yang dibaca perusahaan. Hanya file PDF yang diterima.</span>
      <?php if ($hasProfileCv): ?>
        <label class="check"><input type="radio" name="cv_source" value="profile" <?= old('cv_source', 'profile') === 'profile' ? 'checked' : '' ?>> Pakai <?= term('CV utama', 'CV yang kamu simpan di menu CV & Dokumen') ?>ku (<?= e($user['cv_original']) ?>)</label>
        <label class="check"><input type="radio" name="cv_source" value="upload" <?= old('cv_source') === 'upload' ? 'checked' : '' ?>> Unggah CV baru</label>
      <?php endif; ?>
      <input class="input" type="file" id="cv" name="cv" accept="application/pdf,.pdf" data-max="<?= $maxPdf ?>" aria-label="Unggah CV"><?= field_error('cv') ?>
    </div>
    <div class="field"><label for="portfolio">Portofolio <span class="muted">(PDF, opsional)</span></label><span class="hint">Kumpulan karya/proyek yang menunjukkan kemampuanmu (mis. desain, kode, tulisan). Disarankan untuk bidang kreatif dan teknologi.</span><input class="input" type="file" id="portfolio" name="portfolio" accept="application/pdf,.pdf" data-max="<?= $maxPdf ?>"><?= field_error('portfolio') ?></div>
    <div class="field"><label for="extra">Dokumen tambahan <span class="muted">(PDF, opsional)</span></label><span class="hint">Pelengkap lain bila diminta, mis. transkrip nilai, surat pengantar kampus, atau sertifikat.</span><input class="input" type="file" id="extra" name="extra" accept="application/pdf,.pdf" data-max="<?= $maxPdf ?>"><?= field_error('extra') ?></div>
    <div class="field"><label for="motivation">Motivasi / pesan singkat <span class="muted">(opsional, tapi sangat membantu)</span></label><span class="hint">2–4 kalimat: kenapa tertarik dengan posisi ini dan apa yang bisa kamu kontribusikan.</span><textarea class="textarea" id="motivation" name="motivation" maxlength="1500" data-count="mcount" placeholder="Ceritakan kenapa kamu cocok untuk posisi ini"><?= e(old('motivation')) ?></textarea><span class="hint" id="mcount"></span><?= field_error('motivation') ?></div>
    <div class="form-actions"><button class="btn btn-lg" type="submit"><?= icon('send') ?> Kirim lamaran</button><a class="btn btn-ghost btn-lg" href="<?= e(url('internship.php?id=' . (int)$i['id'])) ?>">Batal</a></div>
  </form>
  <aside class="card"><div class="row"><?= company_logo(['name' => $i['company_name'], 'logo' => $i['company_logo']]) ?><div><p class="muted small"><?= e($i['company_name']) ?></p><h3><?= e($i['title']) ?></h3></div></div>
    <dl class="kv mt"><dt>Lokasi</dt><dd><?= e($i['location']) ?></dd><dt>Durasi</dt><dd><?= (int)$i['duration_months'] ?> bulan</dd><dt>Deadline</dt><dd><?= e(format_date($i['deadline'])) ?></dd></dl>
    <p class="small muted mt">Setelah dikirim, pantau statusnya di <strong>Lamaran Saya</strong>. Notifikasi muncul di dashboard (belum lewat email).</p></aside>
</div>
<?php page_end();
