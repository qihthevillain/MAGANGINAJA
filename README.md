# MAGANGIN AJA

Platform pencarian & pendaftaran magang untuk mahasiswa dan fresh graduate.
Dibuat dengan **PHP + MySQL**, jalan langsung di **XAMPP** — **tanpa terminal / CMD / npm**.

## Cara pasang (sekali saja, ±5 menit)

1. **Pasang XAMPP** (https://www.apachefriends.org) kalau belum punya.
2. **Salin folder `magangin-aja`** ke `C:\xampp\htdocs\` sehingga jadi `C:\xampp\htdocs\magangin-aja\`.
3. Buka **XAMPP Control Panel**, klik **Start** pada **Apache** dan **MySQL** (keduanya harus hijau).
4. Buka browser: **http://localhost/magangin-aja/**
   Karena belum terpasang, kamu otomatis dibawa ke halaman **Pasang MAGANGIN AJA**.
5. Isi form:
   - Bagian database: biarkan bawaan (host `127.0.0.1`, user `root`, password kosong).
   - Buat **akun admin** (nama, email, password pilihanmu).
   - Centang **data contoh** kalau mau lowongan demo.
6. Klik **Pasang sekarang** → masuk dengan akun admin tadi. Selesai.

Seterusnya, cukup **Start Apache + MySQL** di XAMPP lalu buka http://localhost/magangin-aja/ — tidak perlu perintah apa pun.

## Pembaruan versi ini (audit & penyempurnaan)

Ringkasan lengkap ada di **AUDIT.md**. Intinya: penjelasan status + progress tracker, panduan & FAQ, kebijakan privasi & syarat, validasi jadwal interview (online wajib link, tidak boleh masa lalu), sinkronisasi status saat interview dibatalkan/selesai, ekspor CSV sesuai filter, tombol hapus data demo, pemeriksaan kesiapan publikasi, header keamanan, dan perbaikan CSRF.

**Memperbarui dari versi sebelumnya?** Tidak ada perubahan struktur database, jadi data lama tetap aman. Cukup timpa semua file *kecuali* folder `storage/` dan file `config/config.local.php`, lalu muat ulang browser (Ctrl+F5).

## Cara pakai singkat

- **Mahasiswa**: Daftar → langsung masuk ke dashboard → Cari Magang → Lamar (unggah CV PDF) → pantau status, jadwal interview, dan notifikasi.
- **Admin**: Masuk dengan akun admin → kelola lowongan & perusahaan, lihat pelamar (pratinjau/unduh CV), ubah status (pelamar otomatis dapat notifikasi), jadwalkan interview, kelola pengguna, lihat laporan & ekspor CSV.
- Dashboard (`/user/*` dan `/admin/*`) **tidak bisa dibuka tanpa login**. Admin tidak bisa dibuat lewat form daftar publik; hanya lewat installer atau oleh admin lain di menu *Data Pengguna*.

## Lupa password

Tidak ada server email, jadi alurnya: pengguna klik *Lupa password* → admin menerima notifikasi → admin buka *Data Pengguna* → **Reset password** → admin memberikan password sementara (tampil sekali) ke pengguna.
Jika admin sendiri lupa password: hapus `storage/installed.lock` dan `config/config.local.php`, lalu pasang ulang dengan database baru (atau reset lewat phpMyAdmin).

## Masalah umum

| Gejala | Solusi |
|---|---|
| "Database belum bisa dihubungi" | MySQL belum Start di XAMPP |
| Port 80 dipakai aplikasi lain | Ubah port Apache di XAMPP, buka `http://localhost:PORT/magangin-aja/` |
| Upload PDF gagal | Pastikan file PDF asli, maks. 2 MB |
| Mau pasang ulang | Hapus `storage/installed.lock` & `config/config.local.php`, buka `install.php` lagi |

## Struktur folder

```
index.php, internships.php, internship.php   halaman publik
login.php, register.php, forgot-password.php, logout.php
install.php                                  installer web
download.php                                 penyaji dokumen privat (cek izin)
user/                                        dashboard mahasiswa
admin/                                       dashboard admin
app/Core, app/Models, app/Helpers            logika (database, auth, validasi, upload, model)
includes/                                    layout & potongan tampilan
assets/css, assets/js, assets/img            tampilan
database/schema.sql, demo_seed.php           skema & data contoh
storage/documents                            CV/portofolio (privat, tidak bisa diakses langsung)
```

## Keamanan yang diterapkan

Password di-hash (`password_hash`), semua query memakai prepared statement (anti SQL injection), semua output di-escape (anti XSS), token CSRF di setiap form POST, session aman (HttpOnly, SameSite), pembatasan percobaan login (5x / 15 menit), pengecekan peran di setiap halaman, upload PDF divalidasi isi file asli + ukuran + nama acak, dokumen hanya bisa diunduh pemilik/admin, folder `app/ config/ database/ includes/ storage/` diblokir lewat `.htaccess`.

## Catatan jujur

- Data lowongan/perusahaan contoh berlabel **(Demo)**; tidak ada testimoni palsu.
- Tidak ada pengiriman email (butuh server email); notifikasi muncul di dalam aplikasi.
- Pengujian otomatis saya jalankan memakai SQLite karena MySQL tidak tersedia di lingkungan pengembangan; kode SQL ditulis kompatibel MySQL, tetapi **uji pertama di MySQL XAMPP milikmu** — kalau ada error, kirim isi `storage/logs/php-error.log`.
