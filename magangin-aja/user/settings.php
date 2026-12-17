<?php
require __DIR__ . '/_boot.php';
use App\Core\Validator;
use App\Models\{User, Activity};

if (is_post()) {
    verify_csrf();
    $act = post_str('action');
    $cur = (string)($_POST['current_password'] ?? '');
    if (!password_verify($cur, $user['password_hash'])) back_with_errors(['current_password' => 'Password saat ini salah.'], ['_a' => $act, 'email' => post_str('email')], 'user/settings.php');
    if ($act === 'password') {
        $d = ['new_password' => (string)($_POST['new_password'] ?? ''), 'confirm_password' => (string)($_POST['confirm_password'] ?? '')];
        $v = new Validator($d);
        $v->required('new_password', 'Password baru')->password('new_password', 'Password baru')->matches('confirm_password', 'new_password', 'Konfirmasi password tidak sama.');
        if ($d['new_password'] === $cur && !isset($v->errors['new_password'])) $v->errors['new_password'] = 'Password baru harus berbeda dari yang lama.';
        if (!$v->ok()) back_with_errors($v->errors, [], 'user/settings.php');
        User::setPassword((int)$user['id'], $d['new_password']);
        Activity::log((int)$user['id'], 'password', 'Ganti password');
        flash('success', 'Password berhasil diganti.');
    } elseif ($act === 'email') {
        $email = strtolower(post_str('email'));
        $v = new Validator(['email' => $email]);
        $v->required('email', 'Email')->email('email');
        if ($v->ok() && User::emailTaken($email, (int)$user['id'])) $v->errors['email'] = 'Email itu sudah dipakai akun lain.';
        if (!$v->ok()) back_with_errors($v->errors, ['email' => $email], 'user/settings.php');
        User::update((int)$user['id'], ['email' => $email]);
        flash('success', 'Email berhasil diganti.');
    }
    redirect('user/settings.php');
}
page_begin(['layout' => 'user', 'active' => 'settings', 'title' => 'Pengaturan', 'intro' => 'Ganti password atau email. Demi keamanan, kamu perlu memasukkan password saat ini.']);
?>
<div class="grid cols-2" style="align-items:start">
  <form class="card stack" method="post" data-once novalidate><?= csrf_field() ?><input type="hidden" name="action" value="password"><h2 style="font-size:1.15rem">Ganti password</h2>
    <div class="field"><label for="cp1">Password saat ini</label><input class="input" id="cp1" name="current_password" type="password" autocomplete="current-password" required><?= old('_a') !== 'email' ? field_error('current_password') : '' ?></div>
    <div class="field"><label for="np">Password baru</label><input class="input" id="np" name="new_password" type="password" autocomplete="new-password" required><span class="hint">Min. 8 karakter, huruf + angka.</span><?= field_error('new_password') ?></div>
    <div class="field"><label for="cf">Ulangi password baru</label><input class="input" id="cf" name="confirm_password" type="password" autocomplete="new-password" required><?= field_error('confirm_password') ?></div>
    <button class="btn" type="submit">Simpan password</button></form>
  <form class="card stack" method="post" data-once novalidate><?= csrf_field() ?><input type="hidden" name="action" value="email"><h2 style="font-size:1.15rem">Ganti email</h2>
    <div class="field"><label for="em">Email baru</label><input class="input" id="em" name="email" type="email" value="<?= e(old('email', $user['email'])) ?>" required><?= field_error('email') ?></div>
    <div class="field"><label for="cp2">Password saat ini</label><input class="input" id="cp2" name="current_password" type="password" autocomplete="current-password" required><?= old('_a') === 'email' ? field_error('current_password') : '' ?></div>
    <button class="btn" type="submit">Simpan email</button></form>
</div>
<?php page_end();
