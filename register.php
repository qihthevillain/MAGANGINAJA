<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/includes/layout.php';

use App\Core\{Auth, Validator};
use App\Models\{User, Notification, Activity, Setting};

if (Auth::check()) redirect(Auth::home(Auth::user()));
$next = safe_next($_GET['next'] ?? ($_POST['next'] ?? null));
$closed = Setting::get('registration_open', '1') !== '1';

if (is_post()) {
    verify_csrf();
    if ($closed) { flash('error', 'Pendaftaran akun baru sedang ditutup.'); redirect('register.php'); }
    $d = ['agree' => !empty($_POST['agree']) ? '1' : '', 'name' => post_str('name'), 'email' => strtolower(post_str('email')), 'phone' => post_str('phone'), 'university' => post_str('university'), 'major' => post_str('major'),
          'graduation_year' => post_str('graduation_year'), 'password' => (string)($_POST['password'] ?? ''), 'confirm_password' => (string)($_POST['confirm_password'] ?? '')];
    $v = new Validator($d);
    $v->required('name', 'Nama lengkap')->min('name', 'Nama', 3)->max('name', 'Nama', 120)
      ->required('email', 'Email')->email('email')->max('email', 'Email', 190)
      ->phone('phone')->max('university', 'Universitas', 150)->max('major', 'Jurusan', 150)
      ->intRange('graduation_year', 'Tahun lulus', 1990, (int)date('Y') + 8)
      ->required('password', 'Password')->password('password')
      ->required('confirm_password', 'Konfirmasi password')->matches('confirm_password', 'password', 'Konfirmasi password tidak sama.')
      ->custom('agree', !empty($_POST['agree']), 'Kamu perlu menyetujui Syarat & Ketentuan dan Kebijakan Privasi.');
    if ($v->ok() && stripos($d['password'], explode('@', $d['email'])[0]) !== false && strlen(explode('@', $d['email'])[0]) >= 4) $v->errors['password'] = 'Password jangan memuat bagian dari emailmu.';
    if ($v->ok() && User::emailTaken($d['email'])) $v->errors['email'] = 'Email ini sudah terdaftar. Coba masuk, atau pakai email lain.';
    if (!$v->ok()) back_with_errors($v->errors, $d, 'register.php' . ($next ? '?next=' . urlencode($next) : ''));

    $id = User::create($d, 'user');   // peran SELALU 'user' — admin tidak bisa dibuat dari sini
    Notification::create($id, 'Selamat datang di MAGANGIN AJA 👋', 'Lengkapi profil dan unggah CV supaya lamaranmu lebih meyakinkan.', 'user/profile.php');
    Notification::notifyAdmins('Pengguna baru', $d['name'] . ' baru mendaftar.', 'admin/users.php');
    Activity::log($id, 'register', 'Akun baru: ' . $d['email']);
    Auth::login(User::find($id), true);
    flash('success', 'Akun berhasil dibuat. Selamat datang, ' . $d['name'] . '!');
    redirect($next ?: 'user/index.php');
}

page_begin(['layout' => 'auth', 'title' => 'Daftar']);
?>
<div class="auth-wrap">
  <?php include __DIR__ . '/includes/partials/auth_side.php'; ?>
  <div class="auth-main"><div class="auth-box">
    <h1>Buat akun</h1><p class="muted">Gratis, dan cuma butuh satu menit. Akun ini untuk <strong>pencari magang</strong>; akun admin dibuat oleh pengelola platform.</p>
    <div class="mt"><?= render_flashes() ?></div>
    <?php if ($closed): ?><div class="alert alert-info"><?= icon('info') ?><span>Pendaftaran akun baru sedang ditutup oleh admin.</span></div><?php else: ?>
    <form method="post" class="stack" data-once novalidate>
      <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next ?? '') ?>">
      <div class="field"><label for="name">Nama lengkap</label><input class="input <?= error_for('name') ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= e(old('name')) ?>" autocomplete="name" required><span class="hint">Sesuai identitas, karena akan dibaca perusahaan.</span><?= field_error('name') ?></div>
      <div class="field"><label for="email">Email</label><input class="input <?= error_for('email') ? 'is-invalid' : '' ?>" id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="email" required><span class="hint">Dipakai untuk masuk. Pemberitahuan tampil di dashboard, bukan lewat email.</span><?= field_error('email') ?></div>
      <div class="form-grid">
        <div class="field"><label for="university">Universitas <span class="muted">(opsional)</span></label><input class="input" id="university" name="university" value="<?= e(old('university')) ?>"><?= field_error('university') ?></div>
        <div class="field"><label for="major">Jurusan <span class="muted">(opsional)</span></label><input class="input" id="major" name="major" value="<?= e(old('major')) ?>"><?= field_error('major') ?></div>
        <div class="field"><label for="graduation_year">Tahun lulus <span class="muted">(opsional)</span></label><input class="input" id="graduation_year" name="graduation_year" inputmode="numeric" maxlength="4" placeholder="mis. 2027" value="<?= e(old('graduation_year')) ?>"><?= field_error('graduation_year') ?></div>
        <div class="field"><label for="phone">No. telepon <span class="muted">(opsional)</span></label><input class="input" id="phone" name="phone" inputmode="tel" placeholder="08xxxxxxxxxx" value="<?= e(old('phone')) ?>"><?= field_error('phone') ?></div>
      </div>
      <div class="field"><label for="password">Password</label><div class="input-wrap"><input class="input <?= error_for('password') ? 'is-invalid' : '' ?>" id="password" name="password" type="password" autocomplete="new-password" required><button class="input-icon" type="button" data-toggle-password="password" aria-label="Tampilkan password"><?= icon('eye') ?></button></div><div class="meter" data-meter="password" aria-live="polite"><span class="meter-bar"><i></i></span><span class="meter-text small muted">Kekuatan password</span></div>
        <ul class="reqs small" data-reqs="password"><li data-req="len">Minimal 8 karakter</li><li data-req="alpha">Ada huruf</li><li data-req="num">Ada angka</li></ul><?= field_error('password') ?></div>
      <div class="field"><label for="confirm_password">Ulangi password</label><input class="input <?= error_for('confirm_password') ? 'is-invalid' : '' ?>" id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required><?= field_error('confirm_password') ?></div>
      <div class="field"><label class="check"><input type="checkbox" name="agree" value="1" <?= old('agree') ? 'checked' : '' ?>> <span>Saya setuju dengan <a href="<?= e(url('terms.php')) ?>" target="_blank">Syarat &amp; Ketentuan</a> dan <a href="<?= e(url('privacy.php')) ?>" target="_blank">Kebijakan Privasi</a>.</span></label><?= field_error('agree') ?></div>
      <div class="intro"><?= icon('info') ?><p><strong>Setelah daftar:</strong> kamu langsung masuk ke dashboard (tanpa verifikasi email). Lengkapi profil dan unggah CV, lalu mulai melamar.</p></div>
      <button class="btn btn-lg btn-block" type="submit">Daftar &amp; mulai</button>
    </form>
    <?php endif; ?>
    <p class="muted mt-lg" style="text-align:center">Sudah punya akun? <a href="<?= e(url('login.php' . ($next ? '?next=' . urlencode($next) : ''))) ?>">Masuk</a></p>
  </div></div>
</div>
<?php page_end();
