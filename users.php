<?php
require __DIR__ . '/_boot.php';
use App\Core\Validator;
use App\Models\{User, Activity, Notification};

if (is_post()) {
    verify_csrf();
    $act = post_str('action');
    $target = User::find((int)($_POST['id'] ?? 0));
    if ($act === 'add_admin') {
        $d = ['name' => post_str('name'), 'email' => strtolower(post_str('email')), 'password' => (string)($_POST['password'] ?? '')];
        $v = new Validator($d);
        $v->required('name', 'Nama')->max('name', 'Nama', 120)->required('email', 'Email')->email('email')->required('password', 'Password')->password('password');
        if (!password_verify((string)($_POST['admin_password'] ?? ''), $admin['password_hash'])) $v->errors['admin_password'] = 'Password kamu salah.';
        if (!isset($v->errors['email']) && User::emailTaken($d['email'])) $v->errors['email'] = 'Email sudah terdaftar.';
        if (!$v->ok()) back_with_errors($v->errors, ['name' => $d['name'], 'email' => $d['email'], '_a' => 'add'], 'admin/users.php');
        $nid = User::create($d, 'admin');
        Activity::log((int)$admin['id'], 'admin_add', 'Admin baru: ' . $d['email']);
        flash('success', 'Admin baru dibuat: ' . $d['email']);
    } elseif ($target && $act === 'toggle') {
        if ((int)$target['id'] === (int)$admin['id']) flash('error', 'Kamu tidak bisa menonaktifkan akunmu sendiri.');
        elseif ($target['role'] === 'admin' && (int)$target['is_active'] === 1 && User::activeAdminCount() <= 1) flash('error', 'Harus ada minimal satu admin aktif.');
        else {
            User::update((int)$target['id'], ['is_active' => (int)$target['is_active'] === 1 ? 0 : 1]);
            Activity::log((int)$admin['id'], 'user_toggle', ((int)$target['is_active'] === 1 ? 'Nonaktifkan ' : 'Aktifkan ') . $target['email']);
            flash('success', 'Akun ' . $target['name'] . ((int)$target['is_active'] === 1 ? ' dinonaktifkan.' : ' diaktifkan.'));
        }
    } elseif ($target && $act === 'reset' && $target['role'] === 'user') {
        $tmp = 'Tmp-' . strtoupper(bin2hex(random_bytes(3))) . random_int(10, 99);
        User::setPassword((int)$target['id'], $tmp);
        Notification::create((int)$target['id'], 'Password direset admin', 'Admin membuat password sementara untukmu. Setelah masuk, segera ganti password di menu Pengaturan.', 'user/settings.php');
        Activity::log((int)$admin['id'], 'reset_password', $target['email']);
        flash('success', 'Password sementara untuk ' . $target['email'] . ': ' . $tmp . ' — catat sekarang, tidak akan ditampilkan lagi. Sampaikan ke pengguna.');
    }
    redirect('admin/users.php');
}
$q = get_str('q'); $role = get_str('role'); $status = get_str('status');
$total = User::count($q, $role, $status);
$pg = paginate($total, get_page(), 12);
$rows = User::search($q, $role, $status, $pg['per_page'], $pg['offset']);
page_begin(['layout' => 'admin', 'active' => 'users', 'title' => 'Data Pengguna', 'intro' => '<strong>Pengguna</strong> = akun mahasiswa/pencari magang. <strong>Admin</strong> = pengelola platform. Menonaktifkan akun mencegah login tanpa menghapus data. Reset password membuat password sementara yang tampil sekali.']);
?>
<form class="row wrap mb" method="get"><input class="input" style="max-width:300px" name="q" value="<?= e($q) ?>" placeholder="Cari nama, email, kampus" aria-label="Cari">
  <select class="select" style="width:auto" name="role" data-autosubmit aria-label="Peran"><option value="">Semua peran</option><option value="user" <?= $role === 'user' ? 'selected' : '' ?>>Pengguna</option><option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option></select>
  <select class="select" style="width:auto" name="status" data-autosubmit aria-label="Status"><option value="">Semua status</option><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Aktif</option><option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select>
  <button class="btn btn-outline" type="submit"><?= icon('search') ?> Cari</button></form>
<?php if (!$rows): ?><div class="card"><?= empty_state('Pengguna tidak ditemukan', '', '', 'users') ?></div><?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Pengguna</th><th>Peran</th><th>Lamaran</th><th>Terdaftar</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): $self = (int)$r['id'] === (int)$admin['id']; ?><tr><td><div class="row"><?= avatar($r, 'sm') ?><div><strong><?= e($r['name']) ?></strong><br><span class="muted small"><?= e($r['email']) ?></span></div></div></td>
<td><span class="badge badge-<?= $r['role'] === 'admin' ? 'violet' : 'gray' ?>"><?= $r['role'] === 'admin' ? 'Admin' : 'Pengguna' ?></span></td><td><?= (int)$r['app_count'] ?></td><td><?= e(format_date($r['created_at'], true)) ?></td>
<td><span class="badge badge-<?= (int)$r['is_active'] ? 'green' : 'red' ?>"><?= (int)$r['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
<td class="actions"><?php if (!$self): ?>
  <form method="post" style="display:inline" <?= (int)$r['is_active'] ? 'data-confirm="Nonaktifkan akun ' . e($r['name']) . '? Dia tidak akan bisa masuk." data-confirm-ok="Nonaktifkan"' : '' ?>><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-ghost btn-sm" type="submit"><?= (int)$r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
  <?php if ($r['role'] === 'user'): ?><form method="post" style="display:inline" data-confirm="Buat password sementara untuk <?= e($r['name']) ?>? Password lama tidak berlaku lagi." data-confirm-ok="Reset password"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="reset"><button class="btn btn-outline btn-sm" type="submit"><?= icon('key-round') ?> Reset password</button></form><?php endif; ?>
<?php else: ?><span class="muted small">Akun kamu</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?= pagination($pg) ?><?php endif; ?>

<form class="card stack mt-lg" method="post" novalidate data-once style="max-width:620px"><?= csrf_field() ?><input type="hidden" name="action" value="add_admin"><h2 style="font-size:1.1rem">Tambah admin baru</h2><p class="muted small">Admin hanya bisa dibuat dari sini oleh admin yang sedang masuk. Pendaftaran publik tidak bisa membuat admin.</p>
  <div class="form-grid"><div class="field"><label for="an">Nama</label><input class="input" id="an" name="name" value="<?= old('_a') === 'add' ? e(old('name')) : '' ?>"><?= old('_a') === 'add' ? field_error('name') : '' ?></div>
  <div class="field"><label for="ae">Email</label><input class="input" id="ae" name="email" type="email" value="<?= old('_a') === 'add' ? e(old('email')) : '' ?>"><?= old('_a') === 'add' ? field_error('email') : '' ?></div>
  <div class="field"><label for="ap">Password admin baru</label><input class="input" id="ap" name="password" type="password" autocomplete="new-password"><?= old('_a') === 'add' ? field_error('password') : '' ?></div>
  <div class="field"><label for="aa">Passwordmu (konfirmasi)</label><input class="input" id="aa" name="admin_password" type="password" autocomplete="current-password"><?= old('_a') === 'add' ? field_error('admin_password') : '' ?></div></div>
  <button class="btn" type="submit"><?= icon('plus') ?> Tambah admin</button></form>
<?php page_end();
