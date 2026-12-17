<?php
require __DIR__ . '/_boot.php';
use App\Models\{Application, Interview};

$app = Application::find((int)($_GET['id'] ?? ($_POST['id'] ?? 0)));
if (!$app) abort(404);
$self = 'admin/application.php?id=' . (int)$app['id'];

if (is_post()) {
    verify_csrf();
    $act = post_str('action');
    if ($act === 'status') {
        $st = post_str('status'); $note = post_str('note');
        $allowed = array_diff(array_keys(APP_STATUS), ['interview_dijadwalkan']);
        $errors = [];
        if (!in_array($st, $allowed, true)) $errors['status'] = 'Pilih status yang valid. (Untuk interview, gunakan form jadwal di bawah.)';
        if (mb_strlen($note) > 500) $errors['note'] = 'Catatan maksimal 500 karakter.';
        if ($errors) back_with_errors($errors, ['status' => $st, 'note' => $note, '_a' => 'status'], $self);
        if ($st === $app['status'] && $note === '') { flash('info', 'Status tidak berubah.'); redirect($self); }
        Application::changeStatus($app, $st, $note, (int)$admin['id']);
        flash('success', 'Status diperbarui menjadi “' . status_label($st) . '”. Pelamar sudah diberi notifikasi.');
    } elseif ($act === 'note') {
        $n = post_str('admin_note');
        if (mb_strlen($n) > 2000) back_with_errors(['admin_note' => 'Maksimal 2000 karakter.'], ['_a' => 'note'], $self);
        Application::saveAdminNote((int)$app['id'], $n);
        flash('success', 'Catatan internal disimpan (tidak terlihat oleh pelamar).');
    } elseif ($act === 'schedule') {
        $d = ['when' => post_str('when'), 'mode' => post_str('mode', 'online'), 'location' => post_str('location'), 'notes' => post_str('notes')];
        $errors = App\Models\Interview::validate($d, in_array($app['status'], ['diterima', 'ditolak'], true));
        if ($errors) back_with_errors($errors, $d + ['_a' => 'schedule'], $self);
        Interview::schedule($app, date('Y-m-d H:i:00', strtotime(str_replace('T', ' ', $d['when']))), $d['mode'], $d['location'], $d['notes'], (int)$admin['id']);
        flash('success', 'Interview dijadwalkan dan pelamar sudah diberi notifikasi.');
    }
    redirect($self);
}
$history = Application::history((int)$app['id']);
$ivs = Interview::forApplication((int)$app['id']);
$dlbase = fn($f) => url('download.php?type=app&id=' . (int)$app['id'] . '&f=' . $f);
$showCv = !empty($_GET['preview']);
page_begin(['layout' => 'admin', 'active' => 'applicants', 'title' => 'Detail Pelamar', 'intro' => 'Baca profil dan dokumen, lalu perbarui status di kanan. Catatan di “Ubah status” <strong>dilihat pelamar</strong>; “Catatan internal” hanya untuk admin.']);
$on = fn($k) => old('_a') === $k;
?>
<p class="breadcrumb"><a href="<?= e(url('admin/applicants.php')) ?>">Data Pelamar</a> / <?= e($app['user_name']) ?></p>
<div class="dash-grid">
  <div class="stack">
    <div class="card">
      <div class="row"><?= avatar(['name' => $app['user_name']], 'md') ?><div class="grow"><h2 style="font-size:1.25rem"><?= e($app['user_name']) ?></h2><p class="muted small"><?= e($app['user_email']) ?></p></div><?= status_badge($app['status']) ?></div>
      <dl class="kv mt-lg"><dt>Melamar</dt><dd><strong><?= e($app['title']) ?></strong> — <?= e($app['company_name']) ?></dd><dt>Dikirim</dt><dd><?= e(format_datetime($app['created_at'])) ?></dd>
        <dt>Universitas</dt><dd><?= e($app['user_university'] ?: '-') ?></dd><dt>Jurusan</dt><dd><?= e($app['user_major'] ?: '-') ?><?= $app['user_grad'] ? ' (lulus ' . (int)$app['user_grad'] . ')' : '' ?></dd><dt>Telepon</dt><dd><?= e($app['user_phone'] ?: '-') ?></dd>
        <?php if ($app['user_bio']): ?><dt>Bio</dt><dd><?= nl2br(e($app['user_bio'])) ?></dd><?php endif; ?><dt>Motivasi</dt><dd><?= $app['motivation'] ? nl2br(e($app['motivation'])) : '<span class="muted">Tidak diisi</span>' ?></dd></dl>
    </div>
    <div class="card"><div class="card-head"><h2 style="font-size:1.1rem">Dokumen</h2></div><div class="stack">
      <?php foreach (['cv' => ['CV', 'cv_original', 'cv_file'], 'portfolio' => ['Portofolio', 'portfolio_original', 'portfolio_file'], 'extra' => ['Dokumen tambahan', 'extra_original', 'extra_file']] as $k => [$lbl, $orig, $file]): if (!$app[$file]) continue; ?>
        <div class="doc-box"><span class="icon-lg"><?= icon('file-text') ?></span><div class="grow min-0"><p class="strong"><?= e($lbl) ?></p><p class="small muted truncate"><?= e($app[$orig]) ?></p></div>
          <a class="btn btn-outline btn-sm" href="<?= e(url($self . '&preview=' . $k)) ?>"><?= icon('eye') ?> Pratinjau</a><a class="btn btn-sm" href="<?= e($dlbase($k) . '&dl=1') ?>"><?= icon('download') ?> Unduh</a></div>
      <?php endforeach; ?></div>
      <?php $pv = $_GET['preview'] ?? ''; if (in_array($pv, ['cv', 'portfolio', 'extra'], true) && $app[['cv' => 'cv_file', 'portfolio' => 'portfolio_file', 'extra' => 'extra_file'][$pv]]): ?>
        <iframe class="pdf-frame mt" src="<?= e($dlbase($pv)) ?>" title="Pratinjau dokumen"></iframe><?php endif; ?></div>
    <div class="card"><h2 style="font-size:1.1rem" class="mb">Riwayat status</h2><div class="timeline"><?php foreach ($history as $h): ?><div class="tl-item"><p class="strong small"><?= e(status_label($h['status'])) ?></p><?php if ($h['note']): ?><p class="small"><?= e($h['note']) ?></p><?php endif; ?><p class="small muted"><?= e(format_datetime($h['created_at'])) ?><?= $h['changer'] ? ' · ' . e($h['changer']) : '' ?></p></div><?php endforeach; ?></div></div>
  </div>
  <div class="stack">
    <form class="card stack" method="post" novalidate data-once><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$app['id'] ?>"><input type="hidden" name="action" value="status"><h2 style="font-size:1.1rem">Ubah status</h2><p class="small muted">Status saat ini: <?= status_badge($app['status']) ?><br><?= e(status_info($app['status'])[0]) ?></p>
      <div class="field"><label for="status">Status baru</label><select class="select" id="status" name="status"><?php foreach (APP_STATUS as $k => [$label]): if ($k === 'interview_dijadwalkan' && $app['status'] !== $k) continue; ?><option value="<?= $k ?>" <?= $k === ($on('status') ? old('status') : $app['status']) ? 'selected' : '' ?> <?= $k === 'interview_dijadwalkan' ? 'disabled' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><?= $on('status') ? field_error('status') : '' ?></div>
      <div class="field"><label for="note">Catatan untuk pelamar <span class="muted">(opsional)</span></label><textarea class="textarea" id="note" name="note" maxlength="500"><?= $on('status') ? e(old('note')) : '' ?></textarea><span class="hint">Mis. alasan keputusan atau instruksi lanjutan. Pelamar akan membaca ini.</span><?= $on('status') ? field_error('note') : '' ?></div>
      <button class="btn" type="submit">Simpan &amp; beri tahu pelamar</button></form>
    <form class="card stack" method="post" novalidate data-once><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$app['id'] ?>"><input type="hidden" name="action" value="schedule"><h2 style="font-size:1.1rem">Jadwalkan interview</h2>
      <div class="field"><label for="when">Tanggal &amp; jam</label><input class="input" id="when" name="when" type="datetime-local" min="<?= e(date('Y-m-d\TH:i')) ?>" value="<?= $on('schedule') ? e(old('when')) : '' ?>"><span class="hint">Harus di masa depan. Pelamar otomatis diberi notifikasi.</span><?= $on('schedule') ? field_error('when') : '' ?></div>
      <div class="field"><label for="mode">Mode</label><select class="select" id="mode" name="mode"><?= select_options(Interview::MODES, $on('schedule') ? old('mode') : 'online', true) ?></select></div>
      <div class="field"><label for="location">Link meeting (online) / alamat (tatap muka)</label><input class="input" id="location" name="location" value="<?= $on('schedule') ? e(old('location')) : '' ?>"><span class="hint">Online: tempel link lengkap (https://meet.google.com/…). Tatap muka: tulis alamat lengkap.</span><?= $on('schedule') ? field_error('location') : '' ?></div>
      <div class="field"><label for="inotes">Catatan <span class="muted">(opsional)</span></label><textarea class="textarea" id="inotes" name="notes" style="min-height:70px" maxlength="500"><?= $on('schedule') ? e(old('notes')) : '' ?></textarea></div>
      <button class="btn" type="submit"><?= icon('calendar-clock') ?> Jadwalkan</button>
      <?php foreach ($ivs as $iv): ?><p class="small muted">Jadwal: <?= e(format_datetime($iv['scheduled_at'])) ?> (<?= e(Interview::STATUSES[$iv['status']]) ?>) — <a href="<?= e(url('admin/interviews.php')) ?>">kelola</a></p><?php endforeach; ?></form>
    <form class="card stack" method="post" novalidate><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$app['id'] ?>"><input type="hidden" name="action" value="note"><h2 style="font-size:1.1rem">Catatan internal</h2><p class="muted small">Hanya terlihat oleh admin.</p>
      <textarea class="textarea" name="admin_note" maxlength="2000" aria-label="Catatan internal"><?= e($app['admin_note'] ?? '') ?></textarea><?= $on('note') ? field_error('admin_note') : '' ?><button class="btn btn-outline" type="submit">Simpan catatan</button></form>
  </div>
</div>
<?php page_end();
