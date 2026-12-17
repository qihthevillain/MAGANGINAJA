<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$contact = \App\Models\Setting::get('contact_email', config('contact_email'));
page_begin(['title' => 'Syarat & Ketentuan', 'desc' => 'Aturan penggunaan platform MAGANGIN AJA.']);
?>
<div class="container narrow">
  <div class="page-title"><h1>Syarat &amp; Ketentuan</h1><p>Dengan membuat akun dan memakai MAGANGIN AJA, kamu menyetujui ketentuan berikut.</p></div>
  <div class="card prose mt">
    <h2>1. Tentang layanan</h2>
    <p class="mt">MAGANGIN AJA adalah platform yang mempertemukan pencari magang dengan informasi lowongan dan memfasilitasi proses lamaran. Keputusan penerimaan sepenuhnya ada pada pihak penyelenggara magang; MAGANGIN AJA tidak menjamin kamu akan diterima di lowongan mana pun.</p>
    <h2 class="mt-lg">2. Akun</h2>
    <ul class="checklist mt"><li><?= icon('check') ?><span>Isi data dengan benar dan terbaru. Kamu bertanggung jawab atas aktivitas di akunmu.</span></li><li><?= icon('check') ?><span>Jaga kerahasiaan password dan jangan membagikannya.</span></li><li><?= icon('check') ?><span>Satu orang satu akun. Admin dapat menonaktifkan akun yang menyalahgunakan layanan.</span></li></ul>
    <h2 class="mt-lg">3. Lamaran dan dokumen</h2>
    <ul class="checklist mt"><li><?= icon('check') ?><span>Dokumen yang diunggah harus milikmu, asli, dan tidak memuat konten melanggar hukum atau berbahaya.</span></li><li><?= icon('check') ?><span>Kamu setuju dokumen dan data lamaranmu dilihat admin dan diteruskan kepada penyelenggara magang untuk keperluan seleksi.</span></li><li><?= icon('check') ?><span>Lamaran yang sudah dikirim tidak dapat diubah dari akunmu; hubungi admin bila ada kesalahan penting.</span></li></ul>
    <h2 class="mt-lg">4. Larangan</h2>
    <p class="mt">Dilarang memberikan data palsu, mengunggah file berbahaya, mencoba mengakses akun atau data pengguna lain, mengganggu sistem, atau menggunakan layanan untuk penipuan. MAGANGIN AJA tidak pernah meminta pembayaran dari pelamar.</p>
    <h2 class="mt-lg">5. Informasi lowongan</h2>
    <p class="mt">Kami berupaya menjaga informasi tetap akurat, tetapi detail lowongan dapat berubah sewaktu-waktu oleh penyelenggara. Periksa batas pendaftaran dan persyaratan sebelum melamar.</p>
    <h2 class="mt-lg">6. Notifikasi</h2>
    <p class="mt">Pemberitahuan status dan jadwal disampaikan di dalam aplikasi. Kamu bertanggung jawab memeriksanya secara berkala.</p>
    <h2 class="mt-lg">7. Perubahan ketentuan</h2>
    <p class="mt">Ketentuan dapat diperbarui. Penggunaan layanan setelah perubahan berarti kamu menyetujui versi terbaru. Data pribadi diatur dalam <a href="<?= e(url('privacy.php')) ?>">Kebijakan Privasi</a>.</p>
    <h2 class="mt-lg">8. Kontak</h2>
    <p class="mt">Pertanyaan? Hubungi <a href="mailto:<?= e($contact) ?>"><?= e($contact) ?></a>.</p>
  </div>
</div>
<?php page_end();
