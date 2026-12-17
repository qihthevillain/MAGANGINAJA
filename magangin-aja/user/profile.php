<?php
require __DIR__ . '/_boot.php';
use App\Core\{Upload, Validator};
use App\Models\User;

if (is_post()) {
    verify_csrf();
    $act = post_str('action', 'profile');
    if ($act === 'avatar_remove') {
        Upload::deleteImage($user['avatar'], 'avatars'); User::update((int)$user['id'], ['avatar' => null]);
        flash('success', 'Foto profil dihapus.'); redirect('user/profile.php');
    }
    $d = ['name' => post_str('name'), 'phone' => post_str('phone'), 'university' => post_str('university'), 'major' => post_str('major'), 'graduation_year' => post_str('graduation_year'), 'bio' => post_str('bio')];
    $v = new Validator($d);
    $v->required('name', 'Nama')->min('name', 'Nama', 3)->max('name', 'Nama', 120)->phone('phone')->max('university', 'Universitas', 150)->max('major', 'Jurusan', 150)
      ->intRange('graduation_year', 'Tahun lulus', 1990, (int)date('Y') + 8)->max('bio', 'Bio', 600);
    [$avatar, $err] = Upload::image('avatar', 'avatars', 'Foto profil');
    if ($err) $v->errors['avatar'] = $err;
    if (!$v->ok()) { Upload::deleteImage($avatar, 'avatars'); back_with_errors($v->errors, $d, 'user/profile.php'); }
    $upd = ['name' => $d['name'], 'phone' => $d['phone'] ?: null, 'university' => $d['university'] ?: null, 'major' => $d['major'] ?: null,
            'graduation_year' => $d['graduation_year'] !== '' ? (int)$d['graduation_year'] : null, 'bio' => $d['bio'] ?: null];
    if ($avatar) { Upload::deleteImage($user['avatar'], 'avatars'); $upd['avatar'] = $avatar; }
    User::update((int)$user['id'], $upd);
    flash('success', 'Profil berhasil diperbarui.');
    redirect('user/profile.php');
}
$prof = User::completeness($user);
page_begin(['layout' => 'user', 'active' => 'profile', 'title' => 'Profil', 'intro' => 'Data profil dibaca admin saat memproses lamaranmu. Jurusan juga dipakai untuk rekomendasi lowongan.']);
$val = fn($k) => old($k, $user[$k] ?? '');
?>
<div class="dash-grid">
  <form class="card stack" method="post" enctype="multipart/form-data" data-once novalidate><?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <div class="row"><?= avatar($user, 'lg') ?><div class="grow"><h2><?= e($user['name']) ?></h2><p class="muted"><?= e($user['email']) ?></p></div></div>
    <div class="form-grid">
      <div class="field full"><label for="avatar">Foto profil <span class="muted">(JPG/PNG/WEBP, maks. 1 MB)</span></label><input class="input" type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" data-max="<?= (int)config('uploads.max_image_bytes') ?>"><?= field_error('avatar') ?></div>
      <div class="field full"><label for="name">Nama lengkap</label><input class="input" id="name" name="name" value="<?= e($val('name')) ?>" required><?= field_error('name') ?></div>
      <div class="field"><label for="phone">No. telepon</label><input class="input" id="phone" name="phone" value="<?= e($val('phone')) ?>"><?= field_error('phone') ?></div>
      <div class="field"><label for="graduation_year">Tahun lulus</label><input class="input" id="graduation_year" name="graduation_year" inputmode="numeric" maxlength="4" value="<?= e($val('graduation_year')) ?>"><?= field_error('graduation_year') ?></div>
      <div class="field"><label for="university">Universitas</label><input class="input" id="university" name="university" value="<?= e($val('university')) ?>"><?= field_error('university') ?></div>
      <div class="field"><label for="major">Jurusan</label><input class="input" id="major" name="major" value="<?= e($val('major')) ?>"><?= field_error('major') ?></div>
      <div class="field full"><label for="bio">Bio singkat</label><textarea class="textarea" id="bio" name="bio" maxlength="600" data-count="bcount"><?= e($val('bio')) ?></textarea><span class="hint" id="bcount"></span><?= field_error('bio') ?></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Simpan perubahan</button></div>
    <?php if ($user['avatar']): ?><p class="small muted">Ingin menghapus foto? <button class="btn btn-ghost btn-sm" type="submit" name="action" value="avatar_remove" formnovalidate>Hapus foto</button></p><?php endif; ?>
  </form>
  <div class="card"><h3>Kelengkapan profil</h3><p class="stat-value mt"><?= $prof['percent'] ?>%</p><div class="progress mt"><span style="width:<?= $prof['percent'] ?>%"></span></div>
    <?php if ($prof['missing']): ?><p class="muted small mt">Belum diisi: <?= e(implode(', ', $prof['missing'])) ?>.</p><?php endif; ?>
    <?php if (!$user['cv_file']): ?><a class="btn btn-outline btn-sm mt" href="<?= e(url('user/documents.php')) ?>">Unggah CV</a><?php endif; ?></div>
</div>
<?php page_end();
