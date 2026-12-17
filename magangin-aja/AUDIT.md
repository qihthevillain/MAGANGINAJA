# Laporan Audit & Penyempurnaan — MAGANGIN AJA

Dibuat dengan membaca seluruh source (PHP, SQL, CSS, JS) lalu memperbaiki langsung. Stack tetap PHP + MySQL + XAMPP, tanpa npm/Composer/terminal. **Tidak ada perubahan skema database** (tidak perlu migrasi; data lama aman).

## 1. Temuan audit (berdasarkan prioritas)

### Critical / High
| # | Temuan | Status |
|---|---|---|
| H1 | **Pemeriksaan CSRF bisa dilewati** dengan token kosong bila sesi belum punya token (`hash_equals('', '')` bernilai benar). | Diperbaiki (`functions.php`) |
| H2 | **Status lamaran "nyangkut"**: interview dibatalkan/selesai tetapi status lamaran tetap "Interview Dijadwalkan"; tidak ada catatan di riwayat. | Diperbaiki: status disinkronkan + riwayat dicatat |
| H3 | Lamaran diputuskan Diterima/Ditolak tetapi jadwal interview lama masih "Terjadwal" dan tampil ke pelamar. | Diperbaiki: otomatis dibatalkan |
| H4 | Jadwal interview: lokasi online tidak divalidasi (bisa berisi teks apa saja), jadwal ulang tanpa catatan riwayat, notifikasi menuju halaman umum. | Diperbaiki: validasi terpusat `Interview::validate()` |
| H5 | Landing page menampilkan angka statistik (perusahaan/pengguna) yang berasal dari data demo → berpotensi menyesatkan. | Dihapus, diganti penjelasan manfaat |
| H6 | Tidak ada halaman FAQ, panduan, kebijakan privasi, syarat & ketentuan; tidak ada penjelasan arti status. | Ditambahkan |

### Medium
| # | Temuan | Status |
|---|---|---|
| M1 | Pembatasan login hanya per email → penyerang bisa mengunci akun korban tanpa batas per IP dan tidak ada batas per IP. | Ditambah batas per IP (20/15 mnt) |
| M2 | Tidak ada header CSP / Permissions-Policy / HSTS. | Ditambahkan |
| M3 | Form lamaran tanpa konfirmasi & tanpa penjelasan fungsi CV/portofolio/dokumen/motivasi. | Diperbaiki |
| M4 | Dialog konfirmasi hanya bergaya "bahaya"; kombinasi `data-once` + konfirmasi bisa membuat tombol macet setelah Batal. | Diperbaiki (JS) |
| M5 | Ekspor CSV hanya memfilter status. | Ditambah filter lowongan & rentang tanggal |
| M6 | Data demo tidak bisa dihapus dari aplikasi; email kontak contoh tidak diingatkan. | Tombol "Hapus data demo" + kartu "Kesiapan sebelum dipublikasikan" |
| M7 | Registrasi tanpa indikator kekuatan password, tanpa persetujuan syarat, tanpa penjelasan setelah daftar. | Diperbaiki |
| M8 | Admin: kolom form tanpa petunjuk, daftar pelamar tanpa jurusan, filter lowongan sulit. | Diperbaiki |
| M9 | Tidak ada `.htaccess` root (listing folder, file `.sql/.md/.lock` bisa dibuka). | Ditambahkan |

### Low
- Dashboard mahasiswa hanya angka → ditambah kartu **Langkah selanjutnya**.
- Detail lamaran tanpa progress tracker / arti status → ditambahkan (juga versi mobile vertikal).
- Interview online/tatap muka sama tampilannya → online: tombol "Buka link meeting"; tatap muka: alamat + "Lihat di peta".
- Pencarian: tidak ada opsi menampilkan lowongan yang sudah ditutup; urutan mereset filter tersembunyi → diperbaiki.
- Folder kosong `app/Services`, `includes/layouts` dibuang.

## 2. Daftar file
**Diubah:** `app/bootstrap.php`, `app/Core/Auth.php`, `app/Helpers/functions.php`, `app/Helpers/ui.php`, `app/Models/Application.php`, `app/Models/Interview.php`, `index.php`, `register.php`, `login.php`, `includes/layout.php`, `includes/partials/{app_shell_start,public_header,public_footer,search_view,notifications_view}.php`, `user/{index,application,apply,applications,documents,profile,settings,search,interviews}.php`, `admin/{index,application,applicants,companies,company_form,internships,internship_form,interviews,selection,users,reports,settings}.php`, `assets/css/{components,layout}.css`, `assets/js/app.js`, `README.md`.

**Baru:** `faq.php`, `panduan.php`, `privacy.php`, `terms.php`, `user/guide.php`, `admin/guide.php`, `includes/partials/{faq_content,guide_student,guide_admin}.php`, `.htaccess`, `AUDIT.md`.

## 3. Pengujian
Dijalankan otomatis (script HTTP end-to-end) dan browser Chromium (tangkapan layar 390 px dan 1280 px) pada **PHP 8.3 dengan database SQLite**, karena MySQL tidak tersedia di lingkungan pengembangan. **Belum diuji langsung di MySQL/XAMPP dan di browser asli (Chrome Android, Safari)**; kode SQL ditulis kompatibel MySQL, tetapi uji pertama di XAMPP-mu tetap perlu. Bila ada error, kirim `storage/logs/php-error.log`.

Yang diuji: instalasi & penguncian installer, registrasi (termasuk wajib setuju syarat), login/logout, pembatasan percobaan login, hak akses user/admin, akses langsung ke halaman terlindungi, pencarian & filter, detail lowongan, kirim lamaran + upload CV, penolakan file non-PDF, lamaran ganda, unduh dokumen (pemilik/admin/pengguna lain), perubahan status, jadwal interview (masa lalu, online tanpa link, sukses, batal), notifikasi, CSV dengan filter, hapus data demo, serta tidak ada overflow horizontal di halaman utama pada layar 390 px.

**Tidak diuji:** pengiriman file besar > batas PHP di XAMPP, `.htaccess` (server uji bukan Apache), HTTPS, beban/performa.

## 4. Pekerjaan yang masih dibutuhkan sebelum publikasi umum
1. Uji penuh di MySQL/XAMPP, lalu di perangkat Android/iOS sungguhan.
2. Ganti **email kontak** (Admin → Pengaturan) dengan email resmi; **hapus data demo** (tombol di Pengaturan).
3. Pasang **HTTPS** di hosting; pakai user database khusus (bukan `root` tanpa password); pastikan `debug` = false.
4. Pastikan Apache membaca `.htaccess` (`AllowOverride All`) agar folder `app/ config/ database/ includes/ storage/` benar-benar terblokir; cek dengan membuka `/storage/` dan `/config/config.php` di browser (harus ditolak).
5. Teks Kebijakan Privasi & Syarat adalah draf umum; **minta tinjauan hukum** (mis. kesesuaian UU PDP) sebelum publikasi.
6. Pengiriman email (verifikasi, lupa password otomatis) **belum ada**; pemulihan password tetap lewat admin.
7. Backup rutin database dan folder `storage/documents`.
8. Pertimbangkan: lamaran bisa ditarik oleh pelamar, penghapusan akun mandiri, dan kuota otomatis menutup lowongan.
