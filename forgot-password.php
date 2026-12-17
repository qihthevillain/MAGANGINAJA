<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/includes/layout.php';

use App\Core\Auth;
use App\Models\{User, Notification};

if (Auth::check()) redirect(Auth::home(Auth::user()));
$sent = false;
if (is_post()) {
    verify_csrf();
    $email = strtolower(post_str('email'));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) back_with_errors(['email' => 'Masukkan email yang valid.'], ['email' => $email]);
    $u = User::findByEmail($email);
    $key = 'pwreq-' . $email . '-' . date('YmdH');
    if ($u && (int)$u['is_active'] === 1 && $u['role'] === 'user') {
        // Tanpa server email: permintaan masuk ke admin sebagai notifikasi, admin membuat password sementara.
        foreach (App\Core\Database::all("SELECT id FROM users WHERE role = 'admin' AND is_active = 1") as $a) {
            Notification::create((int)$a['id'], 'Permintaan reset password', $u['name'] . ' (' . $u['email'] . ') meminta reset password.', 'admin/users.php?q=' . urlencode($u['email']), $key);
        }
    }
    $sent = true;   // pesan sama apa pun hasilnya (tidak membocorkan email terdaftar)
}
page_begin(['layout' => 'auth', 'title' => 'Lupa password']);
?>
<div class="auth-wrap">
  <?php include __DIR__ . '/includes/partials/auth_side.php'; ?>
  <div class="auth-main"><div class="auth-box">
    <h1>Lupa password?</h1>
    <?php if ($sent): ?>
      <div class="alert alert-success mt"><?= icon('check-circle-2') ?><span>Jika email itu terdaftar, permintaan reset sudah diteruskan ke admin. Admin akan memberimu password sementara; setelah masuk, segera ganti di menu Pengaturan.</span></div>
      <a class="btn btn-outline btn-block" href="<?= e(url('login.php')) ?>">Kembali ke halaman masuk</a>
    <?php else: ?>
      <p class="muted">Masukkan emailmu. Permintaan akan dikirim ke admin, yang kemudian membuatkan password sementara.</p>
      <form method="post" class="stack mt" data-once novalidate><?= csrf_field() ?>
        <div class="field"><label for="email">Email</label><input class="input <?= error_for('email') ? 'is-invalid' : '' ?>" id="email" name="email" type="email" value="<?= e(old('email')) ?>" required autofocus><?= field_error('email') ?></div>
        <button class="btn btn-lg btn-block" type="submit">Kirim permintaan</button>
      </form>
      <p class="mt-lg" style="text-align:center"><a href="<?= e(url('login.php')) ?>">Kembali ke halaman masuk</a></p>
    <?php endif; ?>
  </div></div>
</div>
<?php page_end();
