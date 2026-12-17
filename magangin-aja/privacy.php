<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$contact = \App\Models\Setting::get('contact_email', config('contact_email'));
page_begin(['title' => 'Kebijakan Privasi', 'desc' => 'Data apa yang dikumpulkan MAGANGIN AJA, untuk apa, dan siapa yang bisa melihatnya.']);
?>
<div class="container narrow">
  <div class="page-title"><h1>Kebijakan Privasi</h1><p>Terakhir diperbarui: <?= e(format_date(date('Y-m-d'))) ?></p></div>
  <div class="card prose mt">
    <h2>1. Data yang kami kumpulkan</h2>
    <p class="mt">Saat mendaftar dan memakai MAGANGIN AJA, kami menyimpan: nama, email, password (disimpan dalam bentuk hash, bukan teks asli), dan—jika kamu isi—nomor telepon, universitas, jurusan, tahun lulus, bio, dan foto profil. Saat melamar, kami menyimpan CV, portofolio, dokumen tambahan, dan motivasi yang kamu kirim. Kami juga mencatat riwayat status lamaran, jadwal interview, notifikasi, serta log aktivitas dasar (mis. waktu masuk) dan percobaan login yang gagal untuk keamanan.</p>
    <h2 class="mt-lg">2. Untuk apa data dipakai</h2>
    <p class="mt">Data dipakai untuk menjalankan layanan: menampilkan profil dan lamaranmu, memproses seleksi, menjadwalkan interview, mengirim notifikasi di dalam aplikasi, memberi rekomendasi lowongan berdasarkan jurusan, dan menjaga keamanan akun. Kami tidak menjual data pribadimu.</p>
    <h2 class="mt-lg">3. Siapa yang bisa melihat</h2>
    <ul class="checklist mt"><li><?= icon('check') ?><span><strong>Kamu</strong> dapat melihat dan mengubah profil, CV, dan lamaranmu.</span></li><li><?= icon('check') ?><span><strong>Admin MAGANGIN AJA</strong> dapat melihat profil, lamaran, dan dokumen pelamar untuk memproses seleksi.</span></li><li><?= icon('check') ?><span>Pengguna lain dan pengunjung umum <strong>tidak</strong> dapat melihat data atau dokumenmu. Dokumen disimpan di folder privat dan hanya bisa dibuka setelah pengecekan izin.</span></li></ul>
    <p class="mt">Admin dapat meneruskan informasi pelamar kepada perusahaan terkait sebagai bagian dari proses seleksi magang.</p>
    <h2 class="mt-lg">4. Notifikasi</h2>
    <p class="mt">Saat ini notifikasi hanya tersedia di dalam aplikasi. Kami tidak mengirim email otomatis.</p>
    <h2 class="mt-lg">5. Cookie</h2>
    <p class="mt">Kami memakai cookie sesi yang diperlukan agar kamu tetap masuk. Pilihan “Ingat saya” memperpanjang masa sesi sampai 30 hari. Kami tidak memakai cookie iklan. Halaman memuat font dari Google Fonts, yang dapat menerima alamat IP-mu saat halaman dibuka.</p>
    <h2 class="mt-lg">6. Penyimpanan dan penghapusan</h2>
    <p class="mt">Data disimpan selama akunmu aktif atau selama dibutuhkan untuk proses seleksi. Kamu dapat menghapus CV utama kapan saja dari menu CV &amp; Dokumen. Untuk menghapus akun atau dokumen pada lamaran yang sudah terkirim, hubungi kami di email di bawah.</p>
    <h2 class="mt-lg">7. Keamanan</h2>
    <p class="mt">Kami menerapkan password ter-hash, perlindungan CSRF, pembatasan percobaan login, validasi file unggahan, dan pembatasan akses berdasarkan peran. Tidak ada sistem yang sepenuhnya bebas risiko; gunakan password yang kuat dan unik, dan keluar dari akun saat memakai perangkat bersama.</p>
    <h2 class="mt-lg">8. Hak dan kontak</h2>
    <p class="mt">Untuk meminta salinan, koreksi, atau penghapusan datamu, atau bila ada pertanyaan tentang privasi, hubungi <a href="mailto:<?= e($contact) ?>"><?= e($contact) ?></a>.</p>
  </div>
</div>
<?php page_end();
