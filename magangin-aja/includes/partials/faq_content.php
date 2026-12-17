<?php
// Daftar FAQ (dipakai di faq.php dan beranda). Variabel opsional: $faqLimit (jumlah item).
$maxPdf = format_bytes((int)config('uploads.max_pdf_bytes'));
$contact = \App\Models\Setting::get('contact_email', config('contact_email'));
$faqs = [
    ['Apa itu MAGANGIN AJA?', 'MAGANGIN AJA adalah platform untuk mencari lowongan magang, mengirim lamaran, dan memantau proses seleksi. Platform ini ditujukan bagi mahasiswa aktif dan fresh graduate dari semua jurusan. Admin platform adalah pengelola yang memasukkan data perusahaan dan lowongan serta memproses lamaran.'],
    ['Apakah gratis?', 'Ya. Membuat akun dan melamar tidak dikenai biaya. Waspadai pihak mana pun yang meminta uang atas nama MAGANGIN AJA.'],
    ['Bagaimana cara melamar?', 'Daftar akun, buka detail lowongan, klik “Lamar sekarang”, unggah CV (PDF), tulis motivasi bila perlu, lalu kirim. Kamu akan diminta mengonfirmasi sebelum lamaran dikirim.'],
    ['Dokumen apa yang harus disiapkan dan apa batasannya?', 'Wajib: CV. Opsional: portofolio (contoh karya) dan dokumen tambahan (mis. transkrip atau surat pengantar dari kampus). Semua berformat PDF, maksimal ' . $maxPdf . ' per file.'],
    ['Apa itu “CV utama”?', 'CV utama adalah CV yang kamu simpan di menu CV & Dokumen supaya bisa dipakai ulang di banyak lamaran tanpa mengunggah lagi. Saat melamar, kamu tetap boleh mengunggah CV lain khusus untuk lowongan itu.'],
    ['Apa arti status lamaran?', 'Menunggu Review: lamaran masuk, belum dibaca. Sedang Ditinjau: berkasmu sedang dibaca. Lolos Seleksi Administrasi: berkasmu memenuhi syarat dasar. Interview Dijadwalkan: kamu diundang interview. Sedang Dalam Proses Seleksi: ada tahap lanjutan. Diterima / Ditolak: keputusan akhir. Penjelasan lengkap ada di halaman detail lamaran.'],
    ['Apakah ada email pemberitahuan?', 'Belum. Saat ini semua pemberitahuan (perubahan status, jadwal interview) muncul sebagai notifikasi di dalam aplikasi (ikon lonceng). Cek dashboard secara berkala.'],
    ['Saya lupa password. Bagaimana?', 'Buka “Lupa password” dan masukkan emailmu. Permintaan diteruskan ke admin, yang akan membuatkan password sementara dan menyampaikannya kepadamu. Setelah masuk, segera ganti password di menu Pengaturan. Karena tidak ada pengiriman email otomatis, prosesnya bisa memakan waktu; hubungi ' . $contact . ' bila mendesak.'],
    ['Apakah data dan CV saya aman?', 'CV dan dokumen disimpan di folder privat yang tidak bisa dibuka lewat link langsung. Hanya kamu dan admin yang bisa melihatnya. Lihat Kebijakan Privasi untuk rinciannya.'],
    ['Bisakah saya membatalkan atau mengubah lamaran?', 'Saat ini lamaran yang sudah dikirim tidak bisa diubah. Jika ada kesalahan penting, hubungi admin lewat email kontak.'],
    ['Interview-nya online atau tatap muka?', 'Tergantung perusahaan. Di halaman Jadwal Interview kamu akan melihat modenya: online (ada link meeting) atau tatap muka (ada alamat lokasi).'],
];
if (!empty($faqLimit)) $faqs = array_slice($faqs, 0, (int)$faqLimit);
?>
<div class="faq">
<?php foreach ($faqs as $f): ?>
  <details class="faq-item"><summary><?= e($f[0]) ?></summary><p><?= e($f[1]) ?></p></details>
<?php endforeach; ?>
</div>
