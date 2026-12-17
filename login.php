<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/includes/layout.php';

use App\Core\Auth;
use App\Models\{User, Activity};

if (Auth::check()) redirect(Auth::home(Auth::user()));
$next = safe_next($_GET['next'] ?? ($_POST['next'] ?? null));

if (is_post()) {
    verify_csrf();
    $email = strtolower(post_str('email'));
    $pass = (string)($_POST['password'] ?? '');
    $back = 'login.php' . ($next ? '?next=' . urlencode($next) : '');
    if ($email === '' || $pass === '') back_with_errors(['email' => $email === '' ? 'Email wajib diisi.' : null, 'password' => $pass === '' ? 'Password wajib diisi.' : null], ['email' => $email], $back);
    if (Auth::tooManyAttempts($email)) {
        flash('error', 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . Auth::WINDOW_MIN . ' menit.');
        back_with_errors([], ['email' => $email], $back);
    }
    $user = User::findByEmail($email);
    // Selalu jalankan password_verify agar waktu respons tidak membocorkan apakah email terdaftar
    $hash = $user['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuK1eE5vZ2rQmQ5q0p6wC8m8mM0Yv0Wq.';
    $ok = password_verify($pass, $hash) && $user;
    if (!$ok) {
        Auth::recordFailure($email);
        flash('error', 'Email atau password salah.');
        back_with_errors([], ['email' => $email], $back);
    }
    if ((int)$user['is_active'] !== 1) {
        flash('error', 'Akun ini dinonaktifkan. Hubungi admin untuk bantuan.');
        back_with_errors([], ['email' => $email], $back);
    }
    Auth::clearFailures($email);
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) User::setPassword((int)$user['id'], $pass);
    Auth::login($user, !empty($_POST['remember']));
    Activity::log((int)$user['id'], 'login', 'Masuk ke ' . ($user['role'] === 'admin' ? 'panel admin' : 'dashboard'));
    $intended = safe_next($_SESSION['_intended'] ?? null);
    unset($_SESSION['_intended']);
    $target = $next ?: $intended;
    if ($user['role'] === 'admin') $target = (strpos((string)$target, 'admin/') === 0) ? $target : 'admin/index.php';
    elseif ($target && strpos($target, 'admin/') === 0) $target = null;
    redirect($target ?: Auth::home($user));
}

page_begin(['layout' => 'auth', 'title' => 'Masuk']);
?>
<div class="auth-wrap">
  <?php include __DIR__ . '/includes/partials/auth_side.php'; ?>
  <div class="auth-main"><div class="auth-box">
    <h1>Selamat datang kembali</h1><p class="muted">Masuk dengan email dan password yang kamu daftarkan. Mahasiswa dan admin masuk dari halaman yang sama; kamu otomatis diarahkan sesuai peran.</p>
    <div class="mt"><?= render_flashes() ?></div>
    <form method="post" class="stack" data-once novalidate>
      <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next ?? '') ?>">
      <div class="field"><label for="email">Email</label><input class="input <?= error_for('email') ? 'is-invalid' : '' ?>" id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus><?= field_error('email') ?></div>
      <div class="field"><label for="password">Password</label><div class="input-wrap"><input class="input" id="password" name="password" type="password" autocomplete="current-password" required><button class="input-icon" type="button" data-toggle-password="password" aria-label="Tampilkan password"><?= icon('eye') ?></button></div><?= field_error('password') ?></div>
      <div class="row between wrap"><label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya (30 hari)</label><a class="small" href="<?= e(url('forgot-password.php')) ?>">Lupa password?</a></div>
      <button class="btn btn-lg btn-block" type="submit">Masuk</button>
    </form>
    <p class="muted mt-lg" style="text-align:center">Belum punya akun? <a href="<?= e(url('register.php' . ($next ? '?next=' . urlencode($next) : ''))) ?>">Daftar gratis</a></p>
  </div></div>
</div>
<?php page_end();
