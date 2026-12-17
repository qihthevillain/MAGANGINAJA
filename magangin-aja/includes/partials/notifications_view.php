<?php
// Halaman notifikasi bersama (user & admin). Variabel: $me (array user), $notifBase (mis. 'user/')
use App\Models\Notification;

if (is_post()) {
    verify_csrf();
    $act = post_str('action');
    if ($act === 'read_all') { Notification::markAllRead((int)$me['id']); flash('success', 'Semua notifikasi ditandai sudah dibaca.'); redirect($notifBase . 'notifications.php'); }
    if ($act === 'open') {
        $n = Notification::markRead((int)$me['id'], (int)($_POST['id'] ?? 0));
        $to = $n ? safe_next($n['link']) : null;
        redirect($to ?: $notifBase . 'notifications.php');
    }
    redirect($notifBase . 'notifications.php');
}
$total = Notification::count((int)$me['id']);
$pg = paginate($total, get_page(), 15);
$items = Notification::page((int)$me['id'], $pg['per_page'], $pg['offset']);
$unread = Notification::unreadCount((int)$me['id']);
?>
<?= page_intro('Notifikasi saat ini hanya muncul <strong>di dalam aplikasi</strong> (belum dikirim lewat email). Klik “Buka” untuk menuju halaman terkait.') ?>
<div class="row between wrap mb"><p class="muted"><?= $unread ?> belum dibaca dari <?= $total ?> notifikasi.</p>
  <?php if ($unread): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="btn btn-outline btn-sm" type="submit"><?= icon('check') ?> Tandai semua dibaca</button></form><?php endif; ?></div>
<?php if (!$items): ?><div class="card"><?= empty_state('Belum ada notifikasi', 'Update status lamaran dan jadwal interview akan muncul di sini.', '', 'bell') ?></div>
<?php else: ?>
<div class="stack">
  <?php foreach ($items as $n): ?>
    <form method="post" class="card row" style="<?= $n['is_read'] ? '' : 'border-color:var(--p-300);background:var(--p-50)' ?>"><?= csrf_field() ?><input type="hidden" name="action" value="open"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
      <span class="stat-icon <?= $n['is_read'] ? 'tone-gray' : 'tone-violet' ?>" style="<?= $n['is_read'] ? 'background:var(--gray-bg);color:var(--gray)' : '' ?>"><?= icon('bell') ?></span>
      <div class="grow min-0"><p class="strong"><?= e($n['title']) ?> <?= $n['is_read'] ? '' : '<span class="badge badge-violet">Baru</span>' ?></p><p class="small" style="color:var(--ink-2)"><?= e($n['message']) ?></p><p class="small muted"><?= e(time_ago($n['created_at'])) ?></p></div>
      <button class="btn btn-ghost btn-sm" type="submit"><?= $n['link'] ? 'Buka' : 'Tandai dibaca' ?> <?= icon('chevron-right') ?></button>
    </form>
  <?php endforeach; ?>
</div><?= pagination($pg) ?>
<?php endif; ?>
