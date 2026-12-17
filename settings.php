<?php
require __DIR__ . '/_boot.php';
use App\Core\Validator;
use App\Models\{User, Setting, Activity};

if (is_post()) {
    verify_csrf();
    $act = post_str('action');
    if ($act === 'site') {
        $d = ['contact_email' => post_str('contact_email')];
        $v = new Validator($d);
        $v->required('contact_email', 'Email kontak')->email('contact_email', 'Email kontak');
        if (!$v->ok()) back_with_errors($v->errors + [], $d + ['_a' => 'site'], 'admin/settings.php');
        Setting::set('contact_email', $d['contact_email']);
        Setting::set('registration_open', !empty($_POST['registration_open']) ? '1' : '0');
        Activity::log((int)$admin['id'], 'settings', 'Ubah pengaturan situs');
        flash('success', 'Pengaturan situs disimpan.');
    } elseif ($act === 'purge_demo') {
        $jobs = App\Core\Database::exec('DELETE FROM internships WHERE is_demo = 1 AND id NOT IN (SELECT internship_id FROM applications)');
        $cos = App\Core\Database::exec('DELETE FROM companies WHERE is_demo = 1 AND id NOT IN (SELECT company_id FROM internships)');
        $left = (int)App\Core\Database::value('SELECT (SELECT COUNT(*) FROM internships WHERE is_demo = 1) + (SELECT COUNT(*) FROM companies WHERE is_demo = 1)');
        if ($left === 0) Setting::set('demo_data', '0');
        Activity::log((int)$admin['id'], 'settings', "Hapus data demo ($jobs lowongan, $cos perusahaan)");
        flash($left ? 'info' : 'success', "Data demo dihapus: $jobs lowongan dan $cos perusahaan." . ($left ? " $left data demo masih tersisa karena sudah punya pelamar; arsipkan lowongannya secara manual." : ''));
    } elseif ($act === 'profile') {
        $d = ['name' => post_str('name'), 'email' => strtolower(post_str('email'))];
        $v = new Validator($d);
        $v->required('name', 'Nama')->max('name', 'Nama', 120)->required('email', 'Email')->email('email');
        if (!password_verify((string)($_POST['current_password'] ?? ''), $admin['password_hash'])) $v->errors['current_password'] = 'Password saat ini salah.';
        if (!isset($v->errors['email']) && User::emailTaken($d['email'], (int)$admin['id'])) $v->errors['email'] = 'Email sudah dipakai akun lain.';
        if (!$v->ok()) back_with_errors($v->errors, $d + ['_a' => 'profile'], 'admin/settings.php');
        User::update((int)$admin['id'], $d);
        flash('success', 'Profil admin diperbarui.');
    } elseif ($act === 'password') {
        $d = ['new_password' => (string)($_POST['new_password'] ?? ''), 'confirm_password' => (string)($_POST['confirm_password'] ?? '')];
        $v = new Validator($d);
        $v->required('new_password', 'Password baru')->password('new_password', 'Password baru')->matches('confirm_password', 'new_password', 'Konfirmasi password tidak sama.');
        if (!password_verify((string)($_POST['current_password'] ?? ''), $admin['password_hash'])) $v->errors['current_password'] = 'Password saat ini salah.';
        if (!$v->ok()) back_with_errors($v->errors, ['_a' => 'password'], 'admin/settings.php');
        User::setPassword((int)$admin['id'], $d['new_password']);
        Activity::log((int)$admin['id'], 'password', 'Admin ganti password');
        flash('success', 'Password berhasil diganti.');
    }
    redirect('admin/settings.php');
}
$a = fn($k) => old('_a') === $k;
page_begin(['layout' => 'admin', 'active' => 'settings', 'title' => 'Pengaturan', 'intro' => 'Atur email kontak yang tampil di situs, buka/tutup pendaftaran akun baru, dan kelola akun adminmu.']);
?>
<?php $checks = readiness_checks(); $bad = array_filter($checks, fn($c) => !$c[1]); ?>
<div class="card mb"><h2 style="font-size:1.1rem">Kesiapan sebelum dipublikasikan</h2>
  <p class="muted small">Pemeriksaan otomatis atas hal-hal yang wajib beres sebelum dibuka untuk umum. Ini bukan jaminan keamanan penuh.</p>
  <ul class="stack mt small"><?php foreach ($checks as [$label, $ok, $tip]): ?><li class="row gap-sm" style="align-items:flex-start"><?= icon($ok ? 'check-circle-2' : 'alert-circle') ?><span style="color:<?= $ok ? 'var(--green)' : 'var(--amber)' ?>"><strong><?= e($label) ?></strong><?= $ok ? '' : '<br><span class="muted">' . e($tip) . '</span>' ?></span></li><?php endforeach; ?></ul>
  <?php if (Setting::get('demo_data') === '1' || (int)App\Core\Database::value('SELECT COUNT(*) FROM companies WHERE is_demo = 1') > 0): ?>
  <form method="post" class="mt" data-confirm="Hapus semua perusahaan dan lowongan contoh (Demo) yang belum punya pelamar? Tindakan ini tidak bisa dibatalkan." data-confirm-ok="Hapus data demo"><?= csrf_field() ?><input type="hidden" name="action" value="purge_demo"><button class="btn btn-danger-outline" type="submit"><?= icon('trash-2') ?> Hapus data demo</button></form><?php endif; ?></div>
<div class="grid cols-2" style="align-items:start">
  <form class="card stack" method="post" novalidate data-once><?= csrf_field() ?><input type="hidden" name="action" value="site"><h2 style="font-size:1.1rem">Pengaturan situs</h2>
    <div class="field"><label for="ce">Email kontak (tampil di footer)</label><input class="input" id="ce" name="contact_email" type="email" value="<?= e($a('site') ? old('contact_email') : Setting::get('contact_email', config('contact_email'))) ?>"><?= $a('site') ? field_error('contact_email') : '' ?></div>
    <label class="check"><input type="checkbox" name="registration_open" value="1" <?= Setting::get('registration_open', '1') === '1' ? 'checked' : '' ?>> Izinkan pendaftaran akun baru</label>
    <button class="btn" type="submit">Simpan</button></form>
  <form class="card stack" method="post" novalidate data-once><?= csrf_field() ?><input type="hidden" name="action" value="profile"><h2 style="font-size:1.1rem">Profil admin</h2>
    <div class="field"><label for="pn">Nama</label><input class="input" id="pn" name="name" value="<?= e($a('profile') ? old('name') : $admin['name']) ?>"><?= $a('profile') ? field_error('name') : '' ?></div>
    <div class="field"><label for="pe">Email</label><input class="input" id="pe" name="email" type="email" value="<?= e($a('profile') ? old('email') : $admin['email']) ?>"><?= $a('profile') ? field_error('email') : '' ?></div>
    <div class="field"><label for="pc">Password saat ini</label><input class="input" id="pc" name="current_password" type="password" autocomplete="current-password"><?= $a('profile') ? field_error('current_password') : '' ?></div>
    <button class="btn" type="submit">Simpan profil</button></form>
  <form class="card stack" method="post" novalidate data-once><?= csrf_field() ?><input type="hidden" name="action" value="password"><h2 style="font-size:1.1rem">Ganti password</h2>
    <div class="field"><label for="c1">Password saat ini</label><input class="input" id="c1" name="current_password" type="password" autocomplete="current-password"><?= $a('password') ? field_error('current_password') : '' ?></div>
    <div class="field"><label for="n1">Password baru</label><input class="input" id="n1" name="new_password" type="password" autocomplete="new-password"><?= field_error('new_password') ?></div>
    <div class="field"><label for="n2">Ulangi password baru</label><input class="input" id="n2" name="confirm_password" type="password" autocomplete="new-password"><?= field_error('confirm_password') ?></div>
    <button class="btn" type="submit">Ganti password</button></form>
</div>
<?php page_end();
