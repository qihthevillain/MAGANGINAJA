<?php
require __DIR__ . '/_boot.php';
use App\Core\Validator;
use App\Models\{Internship, Company, Activity};

$id = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));
$cur = $id ? Internship::find($id) : null;
if ($id && !$cur) abort(404);
$companies = Company::options();
$self = 'admin/internship_form.php' . ($id ? '?id=' . $id : '');

if (is_post()) {
    verify_csrf();
    $keys = ['title', 'company_id', 'category', 'location', 'work_type', 'duration_months', 'deadline', 'quota', 'description', 'responsibilities', 'requirements', 'benefits', 'status'];
    $d = [];
    foreach ($keys as $k) $d[$k] = post_str($k);
    $v = new Validator($d);
    $v->required('title', 'Judul')->max('title', 'Judul', 160)->required('company_id', 'Perusahaan')->required('category', 'Kategori')->in('category', 'Kategori', Internship::CATEGORIES)
      ->required('location', 'Lokasi')->max('location', 'Lokasi', 120)->required('work_type', 'Sistem kerja')->in('work_type', 'Sistem kerja', array_keys(Internship::WORK_TYPES))
      ->required('duration_months', 'Durasi')->intRange('duration_months', 'Durasi', 1, 24)->required('deadline', 'Deadline')->date('deadline', 'Deadline')
      ->required('quota', 'Kuota')->intRange('quota', 'Kuota', 1, 999)->required('description', 'Deskripsi')->max('description', 'Deskripsi', 5000)
      ->max('responsibilities', 'Tanggung jawab', 3000)->max('requirements', 'Persyaratan', 3000)->max('benefits', 'Benefit', 2000)
      ->required('status', 'Status')->in('status', 'Status', array_keys(Internship::STATUSES));
    if (!isset($v->errors['company_id']) && !Company::find((int)$d['company_id'])) $v->errors['company_id'] = 'Perusahaan tidak ditemukan.';
    if (!isset($v->errors['deadline']) && !$cur && $d['deadline'] < today()) $v->errors['deadline'] = 'Deadline tidak boleh di masa lalu.';
    // Perlindungan: field textarea tidak boleh dipakai untuk memasukkan nilai di luar daftar
    if (!$v->ok()) back_with_errors($v->errors, $d, $self);
    $row = $d; $row['company_id'] = (int)$d['company_id']; $row['duration_months'] = (int)$d['duration_months']; $row['quota'] = (int)$d['quota'];
    foreach (['responsibilities', 'requirements', 'benefits'] as $k) $row[$k] = $d[$k] !== '' ? $d[$k] : null;
    $saved = Internship::save($id ?: null, $row);
    Activity::log((int)$admin['id'], 'internship', ($id ? 'Edit' : 'Tambah') . ' lowongan: ' . $d['title']);
    flash('success', $id ? 'Lowongan diperbarui.' : 'Lowongan ditambahkan.');
    redirect('admin/internships.php');
}
$val = fn($k, $def = '') => old($k, $cur[$k] ?? $def);
page_begin(['layout' => 'admin', 'active' => 'internships', 'title' => $id ? 'Edit Lowongan' : 'Tambah Lowongan', 'intro' => 'Isi sejelas mungkin agar pelamar paham posisinya. Kolom bertanda * wajib diisi. Lowongan baru dengan status <strong>Aktif</strong> langsung tampil di publik.']);
if (!$companies): ?>
  <div class="card"><?= empty_state('Tambahkan perusahaan dulu', 'Lowongan harus terhubung ke sebuah perusahaan.', '<a class="btn" href="' . e(url('admin/company_form.php')) . '">Tambah perusahaan</a>', 'building-2') ?></div>
<?php else: ?>
<form class="card stack" method="post" data-once novalidate style="max-width:880px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="form-grid">
    <div class="field full"><label for="title">Judul posisi <span class="req">*</span></label><input class="input" id="title" name="title" value="<?= e($val('title')) ?>" maxlength="160"><span class="hint">Nama posisi yang singkat dan jelas, mis. “UI/UX Design Intern”.</span><?= field_error('title') ?></div>
    <div class="field"><label for="company_id">Perusahaan <span class="req">*</span></label><select class="select" id="company_id" name="company_id"><option value="">Pilih…</option><?php foreach ($companies as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (string)$c['id'] === (string)$val('company_id') ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><span class="hint">Pemilik lowongan. Belum ada? Tambahkan dulu di menu Data Perusahaan.</span><?= field_error('company_id') ?></div>
    <div class="field"><label for="category">Kategori <span class="req">*</span></label><select class="select" id="category" name="category"><option value="">Pilih…</option><?= select_options(Internship::CATEGORIES, $val('category')) ?></select><span class="hint">Bidang lowongan; dipakai untuk filter dan rekomendasi.</span><?= field_error('category') ?></div>
    <div class="field"><label for="location">Lokasi <span class="req">*</span></label><input class="input" id="location" name="location" value="<?= e($val('location')) ?>"><span class="hint">Kota tempat magang, mis. “Jakarta” atau “Bandung”. Untuk remote tulis kota kantor atau “Indonesia”.</span><?= field_error('location') ?></div>
    <div class="field"><label for="work_type">Sistem kerja <span class="req">*</span></label><select class="select" id="work_type" name="work_type"><?= select_options(Internship::WORK_TYPES, $val('work_type', 'onsite'), true) ?></select><span class="hint">Onsite = di kantor, Hybrid = campuran, Remote = dari mana saja.</span><?= field_error('work_type') ?></div>
    <div class="field"><label for="duration_months">Durasi (bulan) <span class="req">*</span></label><input class="input" id="duration_months" name="duration_months" inputmode="numeric" value="<?= e($val('duration_months', '3')) ?>"><span class="hint">Lama magang, 1–24 bulan.</span><?= field_error('duration_months') ?></div>
    <div class="field"><label for="quota">Kuota <span class="req">*</span></label><input class="input" id="quota" name="quota" inputmode="numeric" value="<?= e($val('quota', '1')) ?>"><span class="hint">Jumlah posisi yang dibuka. Hanya informasi; lowongan tidak ditutup otomatis saat kuota penuh.</span><?= field_error('quota') ?></div>
    <div class="field"><label for="deadline">Batas pendaftaran <span class="req">*</span></label><input class="input" id="deadline" name="deadline" type="date" min="<?= $cur ? '' : e(today()) ?>" value="<?= e($val('deadline')) ?>"><span class="hint">Hari terakhir pelamar bisa melamar. Setelah lewat, lowongan otomatis tidak bisa dilamar.</span><?= field_error('deadline') ?></div>
    <div class="field"><label for="status">Status <span class="req">*</span></label><select class="select" id="status" name="status"><?= select_options(Internship::STATUSES, $val('status', 'active'), true) ?></select><span class="hint">Aktif = tampil di publik. Nonaktif = disembunyikan sementara. Diarsipkan = lowongan selesai (data tetap tersimpan).</span><?= field_error('status') ?></div>
    <div class="field full"><label for="description">Deskripsi <span class="req">*</span></label><textarea class="textarea" id="description" name="description" rows="5" placeholder="Gambaran umum posisi dan tim"><?= e($val('description')) ?></textarea><span class="hint">Jelaskan posisi ini secara umum. Pisahkan paragraf dengan baris kosong.</span><?= field_error('description') ?></div>
    <div class="field full"><label for="responsibilities">Tanggung jawab <span class="muted">(satu poin per baris)</span></label><textarea class="textarea" id="responsibilities" name="responsibilities" placeholder="Membantu membuat desain antarmuka&#10;Menyusun laporan mingguan"><?= e($val('responsibilities')) ?></textarea><?= field_error('responsibilities') ?></div>
    <div class="field full"><label for="requirements">Persyaratan <span class="muted">(satu poin per baris)</span></label><textarea class="textarea" id="requirements" name="requirements" placeholder="Mahasiswa aktif semester 5 ke atas&#10;Menguasai Figma"><?= e($val('requirements')) ?></textarea><?= field_error('requirements') ?></div>
    <div class="field full"><label for="benefits">Benefit <span class="muted">(satu poin per baris)</span></label><textarea class="textarea" id="benefits" name="benefits" placeholder="Sertifikat magang&#10;Uang saku"><?= e($val('benefits')) ?></textarea><?= field_error('benefits') ?></div>
  </div>
  <div class="form-actions"><button class="btn btn-lg" type="submit">Simpan</button><a class="btn btn-ghost btn-lg" href="<?= e(url('admin/internships.php')) ?>">Batal</a></div>
</form>
<?php endif; page_end();
