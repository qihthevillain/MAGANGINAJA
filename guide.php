<?php
require __DIR__ . '/_boot.php';
page_begin(['layout' => 'admin', 'active' => 'guide', 'title' => 'Panduan Admin', 'intro' => 'Baru pertama kali memakai panel admin? Baca urutan kerja di bawah. Semua tindakan penting (hapus, nonaktifkan, reset password) selalu meminta konfirmasi.']);
include __DIR__ . '/../includes/partials/guide_admin.php';
page_end();
