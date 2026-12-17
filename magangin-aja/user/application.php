<?php
require __DIR__ . '/_boot.php';
use App\Models\{Application, Interview};

$app = Application::findForUser((int)($_GET['id'] ?? 0), (int)$user['id']);   // hanya milik sendiri
if (!$app) abort(404);
$history = Application::history((int)$app['id']);
$ivs = Interview::forApplication((int)$app['id']);
$dl = fn(string $f) => url('download.php?type=app&id=' . (int)$app['id'] . '&f=' . $f . '&dl=1');

page_begin(['layout' => 'user', 'active' => 'applications', 'title' => 'Detail Lamaran']);
?>
<?php if (!empty($_GET['baru'])): ?>
  <div class="card success-box" style="margin-top:0"><span class="big"><?= icon('check-circle-2') ?></span><h2>Lamaran terkirim!</h2><p class="muted mt">Lamaranmu sudah diterima. Pantau statusnya di halaman ini; kami akan memberi notifikasi setiap ada perubahan.</p>
    <div class="row gap-sm wrap mt" style="justify-content:center"><a class="btn" href="<?= e(url('user/applications.php')) ?>">Lamaran saya</a><a class="btn btn-outline" href="<?= e(url('user/search.php')) ?>">Cari magang lain</a></div></div>
<?php endif; ?>
<p class="breadcrumb"><a href="<?= e(url('user/applications.php')) ?>">Lamaran Saya</a> / <?= e($app['title']) ?></p>
<div class="dash-grid">
  <div class="stack">
    <div class="card">
      <div class="row" style="align-items:flex-start"><?= company_logo(['name' => $app['company_name'], 'logo' => $app['company_logo']], 'md') ?>
        <div class="grow"><h2 style="font-size:1.3rem"><?= e($app['title']) ?></h2><p class="muted"><?= e($app['company_name']) ?> &middot; <?= e($app['location']) ?></p></div><?= status_badge($app['status']) ?></div>
      <dl class="kv mt-lg"><dt>Dikirim</dt><dd><?= e(format_datetime($app['created_at'])) ?></dd><dt>Sistem kerja</dt><dd><?= work_type_badge($app['work_type']) ?></dd><dt>Durasi</dt><dd><?= (int)$app['duration_months'] ?> bulan</dd>
        <?php if ($app['motivation']): ?><dt>Motivasi</dt><dd><?= nl2br(e($app['motivation'])) ?></dd><?php endif; ?></dl>
      <p class="mt"><a class="link-strong" href="<?= e(url('internship.php?id=' . (int)$app['internship_id'])) ?>">Lihat lowongan <?= icon('arrow-right') ?></a></p>
    </div>
    <div class="card"><h2 style="font-size:1.1rem" class="mb">Posisi lamaranmu</h2>
      <?= status_tracker($app['status'], $history) ?>
      <?php [$meaning, $todo] = status_info($app['status']); ?>
      <div class="status-box"><p class="strong"><?= status_badge($app['status']) ?> <?= e($meaning) ?></p><p class="small mt" style="margin-top:6px"><strong>Yang perlu kamu lakukan:</strong> <?= e($todo) ?></p></div>
    </div>
    <div class="card"><h2 style="font-size:1.1rem" class="mb">Dokumen terkirim</h2>
      <div class="stack">
        <?php foreach (['cv' => ['CV', 'cv_original', 'cv_file'], 'portfolio' => ['Portofolio', 'portfolio_original', 'portfolio_file'], 'extra' => ['Dokumen tambahan', 'extra_original', 'extra_file']] as $k => [$lbl, $orig, $file]): if (!$app[$file]) continue; ?>
          <div class="doc-box"><span class="icon-lg"><?= icon('file-text') ?></span><div class="grow min-0"><p class="strong"><?= e($lbl) ?></p><p class="small muted truncate"><?= e($app[$orig]) ?></p></div>
            <a class="btn btn-outline btn-sm" target="_blank" href="<?= e(url('download.php?type=app&id=' . (int)$app['id'] . '&f=' . $k)) ?>"><?= icon('eye') ?> Lihat</a>
            <a class="btn btn-sm" href="<?= e($dl($k)) ?>"><?= icon('download') ?></a></div>
        <?php endforeach; ?>
      </div></div>
  </div>
  <div class="stack">
    <div class="card"><h2 style="font-size:1.1rem" class="mb">Riwayat status</h2>
      <div class="timeline"><?php foreach ($history as $h): ?><div class="tl-item"><p class="strong small"><?= e(status_label($h['status'])) ?></p><?php if ($h['note']): ?><p class="small" style="color:var(--ink-2)"><?= e($h['note']) ?></p><?php endif; ?><p class="small muted"><?= e(format_datetime($h['created_at'])) ?></p></div><?php endforeach; ?></div></div>
    <div class="card"><h2 style="font-size:1.1rem" class="mb">Kontak perusahaan</h2>
      <p class="small muted">Jika ada pertanyaan tentang lamaran atau interview, hubungi PIC/HR melalui kontak resmi yang dicantumkan admin.</p>
      <?php if (!empty($app['company_contact_name'])): ?><p class="small mt"><strong>PIC/HR:</strong> <?= e($app['company_contact_name']) ?></p><?php endif; ?>
      <div class="row gap-sm wrap mt">
        <?php if (!empty($app['company_contact_phone'])): $wa = preg_replace('/\D+/', '', $app['company_contact_phone']); ?><a class="btn btn-outline btn-sm" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener noreferrer">WhatsApp HR</a><?php endif; ?>
        <?php if (!empty($app['company_contact_email'])): ?><a class="btn btn-outline btn-sm" href="mailto:<?= e($app['company_contact_email']) ?>">Email HR</a><?php endif; ?>
        <?php if (empty($app['company_contact_phone']) && empty($app['company_contact_email'])): ?><span class="small muted">Kontak perusahaan belum tersedia.</span><?php endif; ?>
      </div>
    </div>
    <?php if ($ivs): ?><div class="card"><h2 style="font-size:1.1rem" class="mb">Interview</h2>
      <?php foreach ($ivs as $iv): ?><div class="mb"><p class="strong small"><?= icon('calendar-clock') ?> <?= e(format_datetime($iv['scheduled_at'])) ?> <span class="badge badge-<?= $iv['status'] === 'scheduled' ? 'indigo' : ($iv['status'] === 'done' ? 'green' : 'gray') ?>"><?= e(Interview::STATUSES[$iv['status']]) ?></span></p>
        <p class="small"><strong><?= e(Interview::MODES[$iv['mode']]) ?></strong></p><p class="small"><?= interview_where($iv) ?></p><?php if ($iv['notes']): ?><p class="small muted">Catatan: <?= e($iv['notes']) ?></p><?php endif; ?></div><?php endforeach; ?></div><?php endif; ?>
  </div>
</div>
<?php page_end();
