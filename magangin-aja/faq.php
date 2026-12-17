<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/includes/layout.php';
page_begin(['title' => 'Pertanyaan Umum (FAQ)', 'desc' => 'Jawaban atas pertanyaan yang sering diajukan seputar MAGANGIN AJA.']);
?>
<div class="container narrow">
  <div class="page-title"><h1>Pertanyaan yang sering diajukan</h1><p>Jawaban singkat untuk hal-hal yang paling sering ditanyakan.</p></div>
  <div class="mt"><?php include __DIR__ . '/includes/partials/faq_content.php'; ?>
    <div class="card mt-lg"><h3>Belum menemukan jawabannya?</h3><p class="muted mt">Lihat <a href="<?= e(url('panduan.php')) ?>">panduan langkah demi langkah</a> atau hubungi kami di <a href="mailto:<?= e(\App\Models\Setting::get('contact_email', config('contact_email'))) ?>"><?= e(\App\Models\Setting::get('contact_email', config('contact_email'))) ?></a>.</p></div></div>
</div>
<?php page_end();
