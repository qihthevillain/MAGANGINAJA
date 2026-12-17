<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/includes/layout.php';

use App\Core\Auth;
use App\Models\{Internship, Application};

$i = Internship::find((int)($_GET['id'] ?? 0));
if (!$i || ($i['status'] !== 'active' && !Auth::isAdmin())) abort(404);
$u = Auth::user();
$open = Internship::isOpen($i);
$applied = ($u && $u['role'] === 'user') ? Application::existing((int)$u['id'], (int)$i['id']) : null;
$related = Internship::related($i);
$days = days_between(today(), $i['deadline']);

page_begin(['title' => $i['title'] . ' — ' . $i['company_name']]);
?>
<div class="container" style="padding-top:24px">
  <p class="breadcrumb"><a href="<?= e(url('internships.php')) ?>">Cari Magang</a> / <?= e($i['title']) ?></p>
  <div class="detail-grid">
    <div class="stack">
      <div class="card">
        <div class="row" style="align-items:flex-start;gap:16px"><?= company_logo(['name' => $i['company_name'], 'logo' => $i['company_logo']], 'lg') ?>
          <div><p class="muted"><?= e($i['company_name']) ?></p><h1 style="font-size:1.7rem"><?= e($i['title']) ?></h1>
            <div class="row gap-sm wrap mt"><?= work_type_badge($i['work_type']) ?><span class="badge badge-violet"><?= e($i['category']) ?></span><?php if (!$open): ?><span class="badge badge-gray">Pendaftaran ditutup</span><?php endif; ?></div></div></div>
        <ul class="job-meta mt"><li><?= icon('map-pin') ?><?= e($i['location']) ?></li><li><?= icon('clock') ?><?= (int)$i['duration_months'] ?> bulan</li><li><?= icon('users') ?>Kuota <?= (int)$i['quota'] ?> orang</li></ul>
      </div>
      <div class="card prose"><h2>Deskripsi</h2><div class="mt"><?php foreach (preg_split('/\R{2,}/', trim($i['description'])) as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?></div></div>
      <?php foreach (['responsibilities' => 'Tanggung jawab', 'requirements' => 'Persyaratan', 'benefits' => 'Benefit'] as $col => $title): $list = lines_to_list($i[$col]); if (!$list) continue; ?>
        <div class="card"><h2><?= e($title) ?></h2><ul class="checklist mt"><?php foreach ($list as $li): ?><li><?= icon('check') ?><span><?= e($li) ?></span></li><?php endforeach; ?></ul></div>
      <?php endforeach; ?>
      <div class="card"><h2>Tentang perusahaan</h2><p class="mt"><?= nl2br(e($i['company_description'] ?: 'Belum ada deskripsi perusahaan.')) ?></p>
        <?php if ($i['company_website']): ?><p class="mt"><a class="link-strong" href="<?= e($i['company_website']) ?>" rel="noopener noreferrer nofollow" target="_blank"><?= icon('globe') ?> Kunjungi website <?= icon('external-link') ?></a></p><?php endif; ?>
        <div class="contact-company mt-lg">
          <h3 style="font-size:1rem">Kontak perusahaan</h3>
          <p class="small muted mt">Gunakan kontak resmi berikut jika kamu perlu menanyakan proses lamaran atau koordinasi interview.</p>
          <?php if ($i['company_contact_name']): ?><p class="small mt"><strong>PIC/HR:</strong> <?= e($i['company_contact_name']) ?></p><?php endif; ?>
          <div class="row gap-sm wrap mt">
            <?php if ($i['company_contact_phone']): $wa = preg_replace('/\D+/', '', $i['company_contact_phone']); ?>
              <a class="btn btn-outline btn-sm" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener noreferrer">WhatsApp HR</a>
            <?php endif; ?>
            <?php if ($i['company_contact_email']): ?><a class="btn btn-outline btn-sm" href="mailto:<?= e($i['company_contact_email']) ?>">Email HR</a><?php endif; ?>
            <?php if (!$i['company_contact_phone'] && !$i['company_contact_email']): ?><span class="small muted">Kontak PIC belum dicantumkan oleh admin.</span><?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <aside class="sticky-side stack">
      <div class="card">
        <p class="muted small">Batas pendaftaran</p><p class="strong" style="font-size:1.15rem"><?= e(format_date($i['deadline'])) ?></p>
        <p class="<?= $days >= 0 && $days <= 7 ? 'strong' : 'muted' ?> small" style="<?= $days >= 0 && $days <= 7 ? 'color:var(--amber)' : '' ?>"><?= e(deadline_text($days)) ?></p>
        <div class="mt">
          <?php if ($applied): ?>
            <div class="alert alert-success" style="margin-bottom:12px"><?= icon('check-circle-2') ?><span>Kamu sudah melamar. Status: <?= status_label($applied['status']) ?></span></div>
            <a class="btn btn-outline btn-block" href="<?= e(url('user/application.php?id=' . (int)$applied['id'])) ?>">Lihat lamaranku</a>
          <?php elseif (!$open): ?>
            <button class="btn btn-block" disabled>Pendaftaran ditutup</button>
          <?php elseif ($u && $u['role'] === 'admin'): ?>
            <p class="muted small">Kamu masuk sebagai admin. Admin tidak bisa melamar.</p>
            <a class="btn btn-outline btn-block mt" href="<?= e(url('admin/internship_form.php?id=' . (int)$i['id'])) ?>">Edit lowongan</a>
          <?php elseif ($u): ?>
            <a class="btn btn-lg btn-block" href="<?= e(url('user/apply.php?id=' . (int)$i['id'])) ?>"><?= icon('send') ?> Lamar sekarang</a>
          <?php else: ?>
            <a class="btn btn-lg btn-block" href="<?= e(url('login.php?next=' . urlencode('user/apply.php?id=' . (int)$i['id']))) ?>"><?= icon('send') ?> Masuk untuk melamar</a>
            <p class="muted small mt" style="text-align:center">Belum punya akun? <a href="<?= e(url('register.php?next=' . urlencode('user/apply.php?id=' . (int)$i['id']))) ?>">Daftar gratis</a></p>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($related): ?><div class="stack"><h3>Lowongan serupa</h3><?php foreach ($related as $r) echo internship_row($r); ?></div><?php endif; ?>
    </aside>
  </div>
</div>
<?php page_end();
