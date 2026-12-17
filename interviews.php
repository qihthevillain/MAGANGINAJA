<?php
require __DIR__ . '/_boot.php';
use App\Models\Interview;

if (is_post()) {
    verify_csrf();
    $iv = Interview::find((int)($_POST['id'] ?? 0));
    $act = post_str('action');
    if ($iv) {
        if (in_array($act, ['done', 'cancel'], true)) {
            Interview::setStatus($iv, $act === 'done' ? 'done' : 'cancelled', (int)$admin['id']);
            flash('success', $act === 'done' ? 'Interview ditandai selesai.' : 'Interview dibatalkan dan pelamar diberi tahu.');
        } elseif ($act === 'reschedule') {
            $d = ['when' => post_str('when'), 'mode' => post_str('mode'), 'location' => post_str('location'), 'notes' => post_str('notes')];
            $errors = Interview::validate($d);
            if ($errors) { flash('error', 'Jadwal ulang gagal: ' . implode(' ', $errors)); redirect('admin/interviews.php'); }
            $app = App\Models\Application::find((int)$iv['application_id']);
            Interview::schedule($app, date('Y-m-d H:i:00', strtotime(str_replace('T', ' ', $d['when']))), $d['mode'], $d['location'], $d['notes'], (int)$admin['id'], (int)$iv['id']);
            flash('success', 'Jadwal diperbarui dan pelamar diberi notifikasi.');
        }
    }
    redirect('admin/interviews.php');
}
$status = get_str('status');
if (!isset(Interview::STATUSES[$status])) $status = '';
$rows = Interview::all($status);
page_begin(['layout' => 'admin', 'active' => 'interviews', 'title' => 'Jadwal Interview', 'intro' => 'Kelola semua jadwal: jadwalkan ulang, batalkan, atau tandai selesai. Pelamar otomatis diberi notifikasi saat jadwal berubah atau dibatalkan. Jadwal baru dibuat dari halaman detail pelamar.']);
?>
<div class="tabs"><a class="tab <?= $status === '' ? 'is-active' : '' ?>" href="<?= e(with_query(['status' => null])) ?>">Semua</a><?php foreach (Interview::STATUSES as $k => $l): ?><a class="tab <?= $status === $k ? 'is-active' : '' ?>" href="<?= e(with_query(['status' => $k])) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
<?php if (!$rows): ?><div class="card"><?= empty_state('Belum ada jadwal interview', 'Jadwalkan interview dari halaman detail pelamar.', '<a class="btn" href="' . e(url('admin/applicants.php')) . '">Ke data pelamar</a>', 'calendar-clock') ?></div><?php else: ?>
<div class="stack"><?php foreach ($rows as $iv): $tone = $iv['status'] === 'scheduled' ? 'indigo' : ($iv['status'] === 'done' ? 'green' : 'gray'); ?>
  <div class="card"><div class="row between wrap"><div><p class="strong"><?= e($iv['user_name']) ?> <span class="muted small">· <?= e($iv['user_email']) ?></span></p><p class="small muted"><?= e($iv['title']) ?> — <?= e($iv['company_name']) ?></p>
    <p class="small mt" style="margin-top:8px"><?= icon('calendar-clock') ?> <?= e(format_datetime($iv['scheduled_at'])) ?> · <strong><?= e(Interview::MODES[$iv['mode']]) ?></strong></p><p class="small"><?= interview_where($iv) ?></p><?php if ($iv['notes']): ?><p class="small muted"><?= e($iv['notes']) ?></p><?php endif; ?></div>
    <span class="badge badge-<?= $tone ?>"><?= e(Interview::STATUSES[$iv['status']]) ?></span></div>
    <?php if ($iv['status'] === 'scheduled'): ?>
    <details class="mt"><summary class="link-strong" style="cursor:pointer">Jadwalkan ulang</summary>
      <form method="post" class="form-grid mt" data-once><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$iv['id'] ?>"><input type="hidden" name="action" value="reschedule">
        <div class="field"><label>Tanggal &amp; jam</label><input class="input" type="datetime-local" min="<?= e(date('Y-m-d\TH:i')) ?>" name="when" value="<?= e(str_replace(' ', 'T', substr($iv['scheduled_at'], 0, 16))) ?>" required></div>
        <div class="field"><label>Mode</label><select class="select" name="mode"><?= select_options(Interview::MODES, $iv['mode'], true) ?></select></div>
        <div class="field"><label>Link meeting (online) / alamat (tatap muka)</label><input class="input" name="location" value="<?= e($iv['location']) ?>" required></div>
        <div class="field"><label>Catatan</label><input class="input" name="notes" value="<?= e($iv['notes'] ?? '') ?>"></div>
        <div class="full"><button class="btn btn-sm" type="submit">Simpan jadwal baru</button></div></form></details>
    <div class="row gap-sm mt">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$iv['id'] ?>"><input type="hidden" name="action" value="done"><button class="btn btn-outline btn-sm" type="submit"><?= icon('check') ?> Tandai selesai</button></form>
      <form method="post" data-confirm="Batalkan interview ini? Pelamar akan diberi tahu." data-confirm-ok="Batalkan interview"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$iv['id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-danger-outline btn-sm" type="submit">Batalkan</button></form>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/application.php?id=' . (int)$iv['application_id'])) ?>">Lihat pelamar</a></div><?php endif; ?></div>
<?php endforeach; ?></div><?php endif; ?>
<?php page_end();
