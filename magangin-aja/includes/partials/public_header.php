<?php
use App\Core\Auth;
$u = Auth::user();
$cur = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<a class="sr-only" href="#main">Lewati ke konten</a>
<header class="site-header">
  <div class="container header-bar">
    <a class="brand" href="<?= e(url('')) ?>" aria-label="MAGANGIN AJA — beranda"><img src="<?= e(asset('img/logo.png')) ?>" alt="MAGANGIN AJA"></a>
    <nav class="nav" aria-label="Menu utama">
      <a href="<?= e(url('')) ?>" class="<?= $cur === 'index.php' ? 'is-active' : '' ?>">Beranda</a>
      <a href="<?= e(url('internships.php')) ?>" class="<?= in_array($cur, ['internships.php', 'internship.php'], true) ? 'is-active' : '' ?>">Cari Magang</a>
      <a href="<?= e(url('index.php#cara-kerja')) ?>">Cara Kerja</a>
      <a href="<?= e(url('panduan.php')) ?>" class="<?= $cur === 'panduan.php' ? 'is-active' : '' ?>">Panduan</a>
      <a href="<?= e(url('faq.php')) ?>" class="<?= $cur === 'faq.php' ? 'is-active' : '' ?>">FAQ</a>
    </nav>
    <div class="header-actions">
      <?php if ($u): ?>
        <a class="btn" href="<?= e(url(Auth::home($u))) ?>"><?= icon('layout-dashboard') ?> Ke Dashboard</a>
      <?php else: ?>
        <a class="btn btn-outline" href="<?= e(url('login.php')) ?>">Masuk</a>
        <a class="btn" href="<?= e(url('register.php')) ?>">Daftar Gratis</a>
      <?php endif; ?>
    </div>
    <button class="icon-btn menu-btn" type="button" aria-label="Buka menu" aria-expanded="false"><?= icon('menu') ?></button>
  </div>
</header>
