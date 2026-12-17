<?php
require __DIR__ . '/_boot.php';
$contact = \App\Models\Setting::get('contact_email', config('contact_email'));
page_begin(['layout' => 'user', 'active' => 'guide', 'title' => 'Panduan & Bantuan', 'intro' => 'Panduan singkat memakai MAGANGIN AJA. Butuh bantuan lain? Hubungi <a href="mailto:' . e($contact) . '">' . e($contact) . '</a>.']);
include __DIR__ . '/../includes/partials/guide_student.php';
?>
<h2 class="mt-lg mb">Pertanyaan umum</h2>
<?php include __DIR__ . '/../includes/partials/faq_content.php'; ?>
<?php page_end();
