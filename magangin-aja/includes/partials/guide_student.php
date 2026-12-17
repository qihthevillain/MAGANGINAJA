<?php // Panduan mahasiswa. Dipakai di panduan.php (publik) dan user/guide.php. ?>
<div class="stack">
  <div class="card"><h2>Langkah 1 — Buat akun &amp; lengkapi profil</h2>
    <ol class="steps mt"><li>Klik <strong>Daftar Gratis</strong>, isi nama, email, dan password (minimal 8 karakter, huruf + angka).</li><li>Setelah daftar, kamu langsung masuk ke dashboard. Tidak perlu verifikasi email.</li><li>Buka menu <strong>Profil</strong>: isi universitas, jurusan, tahun lulus, dan bio singkat. Jurusan dipakai untuk rekomendasi lowongan.</li><li>Buka menu <strong>CV &amp; Dokumen</strong> dan simpan <?= term('CV utama', 'CV yang disimpan di akunmu supaya bisa dipakai ulang di banyak lamaran') ?>.</li></ol></div>
  <div class="card"><h2>Langkah 2 — Cari lowongan</h2>
    <ol class="steps mt"><li>Pakai kolom pencarian atau filter: kategori (bidang), lokasi, <?= term('sistem kerja', 'Onsite = di kantor, Hybrid = campuran kantor & rumah, Remote = dari mana saja') ?>, dan durasi.</li><li>Perhatikan <strong>batas pendaftaran</strong> di setiap kartu. Lowongan yang sudah lewat batas tidak bisa dilamar.</li><li>Buka detail lowongan dan baca deskripsi, tanggung jawab, persyaratan, dan benefit sebelum melamar.</li></ol></div>
  <div class="card"><h2>Langkah 3 — Kirim lamaran</h2>
    <ol class="steps mt"><li>Klik <strong>Lamar sekarang</strong>. Pilih CV utama atau unggah CV baru (PDF, maks. <?= e(format_bytes((int)config('uploads.max_pdf_bytes'))) ?>).</li><li>Tambahkan portofolio / dokumen tambahan bila ada (opsional).</li><li>Tulis motivasi singkat: kenapa kamu cocok untuk posisi ini.</li><li>Klik <strong>Kirim lamaran</strong>, lalu konfirmasi. Halaman keberhasilan akan muncul.</li></ol></div>
  <div class="card"><h2>Langkah 4 — Pantau seleksi</h2>
    <p class="mt">Buka <strong>Lamaran Saya</strong> lalu pilih lamaran. Di sana ada progress tracker, arti status saat ini, tindakan yang disarankan, dan riwayat perubahan. Setiap perubahan juga muncul di <strong>notifikasi</strong> (ikon lonceng). Saat ini <strong>tidak ada email pemberitahuan</strong>.</p></div>
  <div class="card"><h2>Langkah 5 — Interview &amp; komunikasi</h2>
    <p class="mt">Jika kamu dijadwalkan interview, jadwalnya muncul di <strong>Jadwal Interview</strong>: tanggal, jam, mode, dan link meeting (online) atau alamat (tatap muka). Kamu juga akan diberi tahu bila jadwal diubah atau dibatalkan.</p>
    <p class="mt">Untuk pertanyaan terkait proses lamaran atau interview, buka detail lowongan/lamaran dan gunakan tombol <strong>WhatsApp HR</strong> atau <strong>Email HR</strong> jika kontak PIC perusahaan sudah dicantumkan admin.</p></div>
  <div class="card"><h2>Arti setiap status</h2>
    <dl class="kv mt-lg" style="grid-template-columns:minmax(150px,230px) 1fr"><?php foreach (APP_STATUS as $k => [$label]): [$meaning, $todo] = status_info($k); ?><dt><?= status_badge($k) ?></dt><dd><?= e($meaning) ?><br><span class="muted"><strong>Yang perlu kamu lakukan:</strong> <?= e($todo) ?></span></dd><?php endforeach; ?></dl></div>
</div>
