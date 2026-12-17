<?php
require __DIR__ . '/_boot.php';
use App\Core\{Validator, Upload};
use App\Models\{Company, Activity};

$id = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));
$cur = $id ? Company::find($id) : null;
if ($id && !$cur) abort(404);
$self = 'admin/company_form.php' . ($id ? '?id=' . $id : '');

if (is_post()) {
    verify_csrf();
    $d = [
        'name' => post_str('name'),
        'industry' => post_str('industry'),
        'location' => post_str('location'),
        'website' => post_str('website'),
        'contact_name' => post_str('contact_name'),
        'contact_email' => post_str('contact_email'),
        'contact_phone' => post_str('contact_phone'),
        'description' => post_str('description')
    ];
    $v = new Validator($d);
    $v->required('name', 'Nama perusahaan')->max('name', 'Nama', 150)->max('industry', 'Industri', 100)->max('location', 'Lokasi', 120)->url('website', 'Website')
      ->max('contact_name', 'Nama PIC', 120)->email('contact_email', 'Email PIC')->max('contact_email', 'Email PIC', 190)->max('contact_phone', 'WhatsApp PIC', 30)
      ->max('description', 'Deskripsi', 3000);
    [$logo, $err] = Upload::image('logo', 'logos', 'Logo');
    if ($err) $v->errors['logo'] = $err;
    if (!$v->ok()) { Upload::deleteImage($logo, 'logos'); back_with_errors($v->errors, $d, $self); }
    $row = array_map(fn($x) => $x !== '' ? $x : null, $d); $row['name'] = $d['name'];
    if ($logo) { if ($cur) Upload::deleteImage($cur['logo'], 'logos'); $row['logo'] = $logo; }
    elseif ($cur && post_str('remove_logo') === '1') { Upload::deleteImage($cur['logo'], 'logos'); $row['logo'] = null; }
    Company::save($id ?: null, $row);
    Activity::log((int)$admin['id'], 'company', ($id ? 'Edit' : 'Tambah') . ' perusahaan: ' . $d['name']);
    flash('success', $id ? 'Perusahaan diperbarui.' : 'Perusahaan ditambahkan.');
    redirect('admin/companies.php');
}
$val = fn($k) => old($k, $cur[$k] ?? '');
page_begin(['layout' => 'admin', 'active' => 'companies', 'title' => $id ? 'Edit Perusahaan' : 'Tambah Perusahaan', 'intro' => 'Informasi ini tampil di halaman detail lowongan. Hanya nama yang wajib; makin lengkap, makin dipercaya pelamar.']);
?>
<form class="card stack" method="post" enctype="multipart/form-data" data-once novalidate style="max-width:760px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="form-grid">
    <div class="field full"><label for="name">Nama perusahaan <span class="req">*</span></label><input class="input" id="name" name="name" value="<?= e($val('name')) ?>"><span class="hint">Nama resmi yang tampil di kartu dan detail lowongan.</span><?= field_error('name') ?></div>
    <div class="field"><label for="industry">Industri</label><input class="input" id="industry" name="industry" value="<?= e($val('industry')) ?>" placeholder="mis. Teknologi, Perbankan"><span class="hint">Bidang usaha perusahaan.</span><?= field_error('industry') ?></div>
    <div class="field"><label for="location">Lokasi</label><input class="input" id="location" name="location" value="<?= e($val('location')) ?>" placeholder="mis. Jakarta"><span class="hint">Kota kantor pusat.</span><?= field_error('location') ?></div>
    <div class="field full"><label for="website">Website</label><input class="input" id="website" name="website" placeholder="https://contoh.com" value="<?= e($val('website')) ?>"><span class="hint">Opsional. Harus diawali http:// atau https://.</span><?= field_error('website') ?></div>
    <div class="field"><label for="contact_name">Nama PIC/HR</label><input class="input" id="contact_name" name="contact_name" placeholder="mis. Budi — HR" value="<?= e($val('contact_name')) ?>"><span class="hint">Orang yang dapat dihubungi pelamar.</span><?= field_error('contact_name') ?></div>
    <div class="field"><label for="contact_phone">WhatsApp PIC</label><input class="input" id="contact_phone" name="contact_phone" placeholder="62812xxxxxxxx" value="<?= e($val('contact_phone')) ?>"><span class="hint">Gunakan format nomor internasional, contoh 62812xxxx.</span><?= field_error('contact_phone') ?></div>
    <div class="field full"><label for="contact_email">Email PIC</label><input class="input" id="contact_email" name="contact_email" type="email" placeholder="hr@perusahaan.com" value="<?= e($val('contact_email')) ?>"><span class="hint">Opsional. Akan menjadi tombol email untuk pelamar.</span><?= field_error('contact_email') ?></div>
    <div class="field full"><label for="description">Deskripsi</label><textarea class="textarea" id="description" name="description" placeholder="Ceritakan singkat tentang perusahaan"><?= e($val('description')) ?></textarea><?= field_error('description') ?></div>
    <div class="field full"><label for="logo">Logo <span class="muted">(JPG/PNG/WEBP, maks. 1 MB)</span></label>
      <?php if ($cur && $cur['logo']): ?><div class="row"><?= company_logo($cur, 'md') ?><label class="check"><input type="checkbox" name="remove_logo" value="1"> Hapus logo saat ini</label></div><?php endif; ?>
      <input class="input" type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/webp" data-max="<?= (int)config('uploads.max_image_bytes') ?>"><?= field_error('logo') ?></div>
  </div>
  <div class="form-actions"><button class="btn btn-lg" type="submit">Simpan</button><a class="btn btn-ghost btn-lg" href="<?= e(url('admin/companies.php')) ?>">Batal</a></div>
</form>
<?php page_end();
