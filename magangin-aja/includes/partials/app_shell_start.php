<?php
// Variabel dari page_begin(): $o, $u, $nav, $prefix
use App\Models\Notification;
$isAdmin = $o['layout'] === 'admin';
$unread = Notification::unreadCount((int)$u['id']);
$latest = Notification::latest((int)$u['id'], 5);
$cur = $o['active'];
?>
<div class="app">
  <div class="scrim"></div>
  <aside class="sidebar" aria-label="Menu dashboard">
    <a class="brand" href="<?= e(url($prefix . 'index.php')) ?>"><img src="<?= e(asset('img/logo.png')) ?>" alt="MAGANGIN AJA"></a>
    <p class="side-label"><?= $isAdmin ? 'Panel Admin' : 'Menu Saya' ?></p>
    <nav>
      <?php foreach ($nav as [$file, $label, $ic, $key]): ?>
        <a class="side-link <?= $cur === $key ? 'is-active' : '' ?>" href="<?= e(url($prefix . $file)) ?>" <?= $cur === $key ? 'aria-current="page"' : '' ?>><?= icon($ic) ?> <?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="side-bottom">
      <form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?>
        <button class="side-link" type="submit"><?= icon('log-out') ?> Keluar</button>
      </form>
    </div>
  </aside>
  <div class="app-main">
    <header class="topbar">
      <button class="icon-btn side-toggle" type="button" data-side-toggle aria-label="Buka menu"><?= icon('menu') ?></button>
      <h1><?= e($o['heading'] ?? $o['title']) ?></h1>
      <div class="right">
        <div class="dropdown">
          <button class="icon-btn" type="button" data-dropdown aria-haspopup="true" aria-expanded="false" aria-label="Notifikasi (<?= $unread ?> belum dibaca)">
            <?= icon('bell') ?><?php if ($unread): ?><span class="notif-dot"><?= $unread > 99 ? '99+' : $unread ?></span><?php endif; ?>
          </button>
          <div class="dropdown-menu">
            <div class="notif-head" style="padding:12px 16px;font-weight:700;border-bottom:1px solid var(--line)">Notifikasi</div>
            <?php if (!$latest): ?><p class="muted small" style="padding:18px 16px">Belum ada notifikasi.</p><?php endif; ?>
            <?php foreach ($latest as $n): ?>
              <a class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>" href="<?= e(url($prefix . 'notifications.php')) ?>"><strong><?= e($n['title']) ?></strong><span class="muted"><?= e(mb_strimwidth($n['message'], 0, 90, '…')) ?></span></a>
            <?php endforeach; ?>
            <a class="notif-item" style="text-align:center;font-weight:600" href="<?= e(url($prefix . 'notifications.php')) ?>">Lihat semua notifikasi</a>
          </div>
        </div>
        <a class="user-chip" href="<?= e(url($isAdmin ? 'admin/settings.php' : 'user/profile.php')) ?>"><?= avatar($u, 'sm') ?><span class="name"><?= e($u['name']) ?></span></a>
      </div>
    </header>
    <div class="content">
      <?= render_flashes() ?>
      <?= !empty($o['intro']) ? page_intro($o['intro']) : '' ?>
