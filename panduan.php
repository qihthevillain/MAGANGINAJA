<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/includes/layout.php';
page_begin(['title' => 'Panduan Penggunaan', 'desc' => 'Panduan langkah demi langkah mencari dan melamar magang di MAGANGIN AJA.']);
?>
<div class="container narrow">
  <div class="page-title"><h1>Panduan penggunaan untuk mahasiswa</h1><p>Dari membuat akun sampai interview, berikut urutan lengkapnya.</p></div>
  <div class="mt"><?php include __DIR__ . '/includes/partials/guide_student.php'; ?></div>
</div>
<?php page_end();
