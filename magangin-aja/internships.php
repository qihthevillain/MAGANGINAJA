<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/includes/layout.php';
page_begin(['title' => 'Cari Magang']);
$searchAction = url('internships.php');
?>
<div class="container">
  <div class="page-title"><h1>Cari Magang</h1><p>Temukan kesempatan magang yang cocok dengan jurusan dan minatmu.</p></div>
  <div class="mt"><?php include __DIR__ . '/includes/partials/search_view.php'; ?></div>
</div>
<?php page_end();
