<?php
// Pengaturan bawaan. Pengaturan khusus komputer ini ditulis otomatis oleh install.php ke config/config.local.php.
return [
    'app_name'      => 'MAGANGIN AJA',
    'debug'         => false,                 // true hanya saat mencari bug; menampilkan detail error
    'timezone'      => 'Asia/Jakarta',
    'base_url'      => null,                  // dibiarkan null: alamat dasar dideteksi otomatis
    'contact_email' => 'halo@magangin.example',
    'per_page'      => 9,
    'db' => [
        'driver'  => 'mysql',
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'magangin_aja',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
        'sqlite_path' => null,                // khusus pengujian
    ],
    'uploads' => [
        'max_pdf_bytes'   => 2 * 1024 * 1024, // CV, portofolio, dokumen: PDF maks 2 MB
        'max_image_bytes' => 1 * 1024 * 1024, // foto profil / logo: maks 1 MB
    ],
];
