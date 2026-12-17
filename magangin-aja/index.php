<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/includes/layout.php';

use App\Core\Database as DB;
use App\Models\Internship;

$latest = Internship::search(['public' => true, 'open_only' => true], 6, 0);
$catCounts = [];
foreach (DB::all("SELECT category, COUNT(*) n FROM internships WHERE status = 'active' AND deadline >= ? GROUP BY category ORDER BY n DESC", [today()]) as $r) $catCounts[$r['category']] = (int)$r['n'];
$catIcons = ['Teknologi Informasi' => 'rocket', 'Desain & Kreatif' => 'sparkles', 'Marketing & Komunikasi' => 'message-square', 'Bisnis & Keuangan' => 'trending-up', 'Sumber Daya Manusia' => 'users', 'Operasional & Logistik' => 'clipboard-list', 'Data & Analitik' => 'bar-chart-3'];

page_begin(['title' => '', 'desc' => 'MAGANGIN AJA: platform pencarian dan pendaftaran magang untuk mahasiswa dan fresh graduate. Cari lowongan, kirim lamaran dengan CV, pantau status seleksi.']);
?>
<section class="hero">
  <div class="container hero-grid">
    <div>
      <span class="badge badge-violet"><?= icon('sparkles') ?>&nbsp;Untuk mahasiswa &amp; fresh graduate</span>
      <h1 class="mt">Temukan magang impianmu, <span>mulai dari sini.</span></h1>
      <p class="lead">Cari lowongan, kirim lamaran dengan CV, dan pantau status seleksi sampai jadwal interview — semuanya di satu tempat.</p>
      <form class="hero-search" method="get" action="<?= e(url('internships.php')) ?>" role="search">
        <input name="q" placeholder="Cari posisi, mis. UI/UX, Data Analyst" aria-label="Cari magang">
        <button class="btn" type="submit"><?= icon('search') ?> Cari</button>
      </form>
      <div class="row gap-sm wrap mt"><a class="btn btn-outline" href="<?= e(url('register.php')) ?>">Buat akun gratis</a><a class="link-strong" href="<?= e(url('internships.php')) ?>">Lihat semua lowongan <?= icon('arrow-right') ?></a></div>
    </div>
    <div class="hero-visual" aria-hidden="true">
      <h3 style="color:#fff">Alur lamaranmu</h3>
      <div class="mini"><?= icon('search') ?><div><strong>1. Cari lowongan</strong><span class="small">Filter kategori, lokasi, durasi</span></div></div>
      <div class="mini"><?= icon('file-up') ?><div><strong>2. Kirim lamaran + CV</strong><span class="small">Unggah PDF, tulis motivasi</span></div></div>
      <div class="mini"><?= icon('bell') ?><div><strong>3. Pantau status</strong><span class="small">Notifikasi setiap ada update</span></div></div>
      <div class="mini"><?= icon('calendar-clock') ?><div><strong>4. Jadwal interview</strong><span class="small">Lihat jadwal di dashboard</span></div></div>
    </div>
  </div>
</section>

<section class="section-alt" style="padding:36px 0"><div class="container">
  <div class="section-head"><div><h2>Untuk siapa MAGANGIN AJA?</h2><p>Platform ini dibuat untuk kamu yang sedang mencari pengalaman kerja pertama.</p></div></div>
  <div class="grid cols-3">
    <div class="card"><span class="stat-icon tone-violet"><?= icon('graduation-cap') ?></span><h3 class="mt">Mahasiswa aktif</h3><p class="muted mt" style="margin-top:6px">Butuh magang untuk kuliah, konversi SKS, atau menambah pengalaman. Semua jurusan boleh mencari.</p></div>
    <div class="card"><span class="stat-icon tone-blue"><?= icon('award') ?></span><h3 class="mt">Fresh graduate</h3><p class="muted mt" style="margin-top:6px">Baru lulus dan ingin mulai berkarier lewat program magang atau magang profesional.</p></div>
    <div class="card"><span class="stat-icon tone-green"><?= icon('target') ?></span><h3 class="mt">Pencari kesempatan baru</h3><p class="muted mt" style="margin-top:6px">Ingin mencoba bidang lain? Jelajahi lowongan berbagai kategori dan bandingkan persyaratannya.</p></div>
  </div></div></section>

<section class="section"><div class="container">
  <div class="section-head"><div><h2>Apa manfaatnya?</h2><p>Semua tahap pencarian magang di satu tempat.</p></div></div>
  <div class="grid cols-4">
    <div class="card"><span class="stat-icon tone-violet"><?= icon('search') ?></span><h3 class="mt">Pencarian jelas</h3><p class="muted small mt" style="margin-top:6px">Filter bidang, lokasi, sistem kerja, dan durasi. Batas pendaftaran selalu terlihat.</p></div>
    <div class="card"><span class="stat-icon tone-blue"><?= icon('file-up') ?></span><h3 class="mt">Lamar tanpa ribet</h3><p class="muted small mt" style="margin-top:6px">Simpan CV sekali, pakai berkali-kali. Ada konfirmasi sebelum lamaran dikirim.</p></div>
    <div class="card"><span class="stat-icon tone-amber"><?= icon('list-checks') ?></span><h3 class="mt">Status transparan</h3><p class="muted small mt" style="margin-top:6px">Lihat tahap seleksi, arti tiap status, dan langkah yang perlu kamu lakukan.</p></div>
    <div class="card"><span class="stat-icon tone-green"><?= icon('bell') ?></span><h3 class="mt">Notifikasi &amp; jadwal</h3><p class="muted small mt" style="margin-top:6px">Update dan jadwal interview muncul di dashboard (belum lewat email).</p></div>
  </div></div></section>

<?php if ($catCounts): ?>
<section class="section"><div class="container">
  <div class="section-head"><div><h2>Jelajahi berdasarkan bidang</h2><p>Pilih bidang yang paling dekat dengan jurusanmu.</p></div></div>
  <div class="grid cols-4">
    <?php foreach ($catCounts as $cat => $n): ?>
      <a class="card row" href="<?= e(url('internships.php?category=' . urlencode($cat))) ?>"><span class="stat-icon tone-violet"><?= icon($catIcons[$cat] ?? 'briefcase') ?></span><div><h3 style="font-size:.97rem"><?= e($cat) ?></h3><p class="muted small"><?= $n ?> lowongan</p></div></a>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<section class="section"><div class="container">
  <div class="section-head"><div><h2>Lowongan terbaru</h2><p>Baru dibuka dan masih menerima lamaran.</p></div><a class="link-strong" href="<?= e(url('internships.php')) ?>">Lihat semua <?= icon('arrow-right') ?></a></div>
  <?php if (!$latest): ?>
    <div class="card"><?= empty_state('Belum ada lowongan', 'Lowongan akan muncul di sini setelah admin menambahkannya.', '', 'briefcase') ?></div>
  <?php else: ?><div class="grid cols-3"><?php foreach ($latest as $i) echo internship_card($i); ?></div><?php endif; ?>
</div></section>

<section class="section section-alt" id="cara-kerja"><div class="container">
  <div class="section-head"><div><h2>Cara kerjanya</h2><p>Empat langkah dari daftar sampai interview.</p></div></div>
  <div class="grid cols-4">
    <?php foreach ([['Buat akun', 'Daftar gratis dengan email, lalu lengkapi profil dan CV-mu.'], ['Cari & lamar', 'Pilih lowongan, unggah CV (PDF), dan kirim lamaran.'], ['Pantau seleksi', 'Lihat status dan riwayat lamaran, lengkap dengan notifikasi.'], ['Interview', 'Jadwal interview dari perusahaan muncul langsung di dashboard.']] as $k => $s): ?>
      <div class="card"><span class="step-num"><?= $k + 1 ?></span><h3><?= e($s[0]) ?></h3><p class="muted mt" style="margin-top:6px"><?= e($s[1]) ?></p></div>
    <?php endforeach; ?>
  </div>
</div></section>

<section class="section" id="faq"><div class="container narrow">
  <div class="section-head"><div><h2>Pertanyaan yang sering diajukan</h2><p>Jawaban cepat sebelum kamu mulai.</p></div><a class="link-strong" href="<?= e(url('faq.php')) ?>">Semua FAQ <?= icon('arrow-right') ?></a></div>
  <?php $faqLimit = 5; include __DIR__ . '/includes/partials/faq_content.php'; ?>
  <p class="muted mt">Butuh bantuan lain? Email kami di <a href="mailto:<?= e(\App\Models\Setting::get('contact_email', config('contact_email'))) ?>"><?= e(\App\Models\Setting::get('contact_email', config('contact_email'))) ?></a> atau baca <a href="<?= e(url('panduan.php')) ?>">panduan lengkap</a>.</p>
  <div class="cta-band mt-lg"><h2>Siap mulai magang?</h2><p>Buat akun gratis dan kirim lamaran pertamamu hari ini.</p><a class="btn btn-lg" href="<?= e(url('register.php')) ?>">Daftar sekarang</a></div>
</div></section>
<?php page_end();
