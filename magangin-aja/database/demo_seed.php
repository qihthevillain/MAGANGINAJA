<?php
// Data contoh (DEMO) — hanya dibuat jika kotak "isi data contoh" dicentang saat instalasi.
// Semua perusahaan diberi label "(Demo)" supaya jelas bukan data nyata.

function seed_demo(PDO $pdo): void
{
    $now = date('Y-m-d H:i:s');
    $ins = function (string $table, array $row) use ($pdo): int {
        $st = $pdo->prepare("INSERT INTO $table (" . implode(',', array_keys($row)) . ') VALUES (' . implode(',', array_fill(0, count($row), '?')) . ')');
        $st->execute(array_values($row));
        return (int)$pdo->lastInsertId();
    };

    $companies = [
        ['Nusantara Digital (Demo)', 'Teknologi Informasi', 'Jakarta', 'https://example.com', 'HR Nusantara Digital', 'hr.nusantara@example.com', '6281200000001', 'Perusahaan contoh yang bergerak di bidang pengembangan perangkat lunak.'],
        ['Kreasi Warna Studio (Demo)', 'Desain & Kreatif', 'Bandung', 'https://example.com', 'Recruitment Kreasi Warna', 'recruitment.kreasi@example.com', '6281200000002', 'Studio desain contoh untuk branding dan produk digital.'],
        ['Bumi Sejahtera Group (Demo)', 'Bisnis & Keuangan', 'Surabaya', 'https://example.com', 'HR Bumi Sejahtera', 'hr.bumi@example.com', '6281200000003', 'Grup usaha contoh di bidang perdagangan dan keuangan.'],
        ['Sinar Media Komunika (Demo)', 'Marketing & Komunikasi', 'Yogyakarta', 'https://example.com', 'Talent Sinar Media', 'talent.sinar@example.com', '6281200000004', 'Agensi komunikasi contoh dengan fokus media sosial.'],
        ['Data Karsa Analitika (Demo)', 'Data & Analitik', 'Remote', 'https://example.com', 'HR Data Karsa', 'hr.datakarsa@example.com', '6281200000005', 'Perusahaan konsultasi data contoh.'],
    ];
    $cid = [];
    foreach ($companies as $c) {
        $cid[] = $ins('companies', ['name' => $c[0], 'industry' => $c[1], 'location' => $c[2], 'website' => $c[3], 'contact_name' => $c[4], 'contact_email' => $c[5], 'contact_phone' => $c[6], 'description' => $c[7], 'is_demo' => 1, 'created_at' => $now, 'updated_at' => $now]);
    }

    $jobs = [
        [0, 'Web Developer Intern', 'Teknologi Informasi', 'Jakarta', 'hybrid', 6, 45, 3, 'Bergabung dengan tim produk untuk membangun fitur web bersama mentor berpengalaman.', "Membangun halaman web dengan HTML, CSS, dan JavaScript\nMembantu pembuatan API sederhana\nMenulis dokumentasi dan pengujian dasar", "Mahasiswa/fresh graduate Informatika atau sejenis\nMemahami dasar HTML, CSS, JavaScript\nMau belajar dan bisa bekerja dalam tim", "Sertifikat magang\nMentoring mingguan\nUang saku (contoh)"],
        [0, 'Mobile App Developer Intern', 'Teknologi Informasi', 'Jakarta', 'onsite', 4, 30, 2, 'Membantu tim mobile mengembangkan aplikasi Android/iOS.', "Mengerjakan fitur aplikasi mobile\nMelakukan uji coba di perangkat nyata", "Paham dasar pemrograman berorientasi objek\nMinat pada pengembangan aplikasi mobile", "Sertifikat magang\nMentoring"],
        [1, 'UI/UX Design Intern', 'Desain & Kreatif', 'Bandung', 'hybrid', 3, 21, 2, 'Belajar merancang pengalaman pengguna untuk produk digital klien.', "Membuat wireframe dan prototipe\nMembantu riset pengguna sederhana", "Familiar dengan Figma atau alat desain serupa\nMemiliki portofolio sederhana", "Sertifikat magang\nPortofolio proyek nyata"],
        [1, 'Graphic Designer Intern', 'Desain & Kreatif', 'Bandung', 'onsite', 3, 12, 1, 'Mendukung tim kreatif membuat materi visual kampanye.', "Membuat materi sosial media\nMenyiapkan aset desain", "Menguasai salah satu: Photoshop/Illustrator/Canva\nTeliti dan kreatif", "Sertifikat magang"],
        [2, 'Finance & Accounting Intern', 'Bisnis & Keuangan', 'Surabaya', 'onsite', 6, 40, 2, 'Membantu tim keuangan menyusun laporan dan rekonsiliasi.', "Input dan rekap transaksi\nMembantu penyusunan laporan bulanan", "Mahasiswa/fresh graduate Akuntansi/Manajemen\nMahir Excel dasar", "Sertifikat magang\nUang saku (contoh)"],
        [2, 'Human Resources Intern', 'Sumber Daya Manusia', 'Surabaya', 'hybrid', 4, 25, 1, 'Mendukung proses rekrutmen dan administrasi karyawan.', "Menyaring CV\nMenjadwalkan wawancara\nMengelola arsip HR", "Komunikasi baik\nTeliti dan rapi", "Sertifikat magang"],
        [3, 'Social Media Specialist Intern', 'Marketing & Komunikasi', 'Yogyakarta', 'remote', 3, 35, 3, 'Mengelola konten dan analitik media sosial klien.', "Membuat kalender konten\nMenulis caption\nMembuat laporan performa", "Menyukai media sosial dan tren digital\nKemampuan menulis baik", "Sertifikat magang\nFleksibel remote"],
        [3, 'Content Writer Intern', 'Marketing & Komunikasi', 'Remote', 'remote', 3, 18, 2, 'Menulis artikel dan naskah untuk berbagai klien.', "Riset topik\nMenulis artikel SEO", "Tata bahasa Indonesia yang baik\nMau belajar SEO", "Sertifikat magang"],
        [4, 'Data Analyst Intern', 'Data & Analitik', 'Remote', 'remote', 6, 50, 2, 'Menganalisis data bisnis dan membuat dashboard untuk klien.', "Membersihkan dan menganalisis data\nMembuat visualisasi\nMenyusun insight", "Paham dasar statistik dan SQL/Excel\nMinat pada analisis data", "Sertifikat magang\nMentoring dari analis senior"],
        [4, 'Business Intelligence Intern', 'Data & Analitik', 'Jakarta', 'hybrid', 4, 5, 1, 'Mendukung tim BI membangun laporan interaktif. (Contoh lowongan yang segera ditutup.)', "Membangun laporan\nMemelihara dataset", "Dasar SQL\nTeliti", "Sertifikat magang"],
        [0, 'Quality Assurance Intern', 'Teknologi Informasi', 'Jakarta', 'onsite', 3, -10, 1, 'Lowongan contoh yang sudah melewati batas pendaftaran.', "Menguji fitur aplikasi", "Teliti", "Sertifikat magang"],
        [2, 'Operations & Logistics Intern', 'Operasional & Logistik', 'Surabaya', 'onsite', 5, 28, 2, 'Membantu koordinasi pengiriman dan stok gudang.', "Mencatat pergerakan stok\nBerkoordinasi dengan kurir", "Teliti dan disiplin\nBisa bekerja lapangan", "Sertifikat magang\nUang saku (contoh)"],
    ];
    foreach ($jobs as $j) {
        $ins('internships', ['company_id' => $cid[$j[0]], 'title' => $j[1], 'category' => $j[2], 'location' => $j[3], 'work_type' => $j[4], 'duration_months' => $j[5],
            'deadline' => date('Y-m-d', strtotime(($j[6] >= 0 ? '+' : '') . $j[6] . ' days')), 'quota' => $j[7], 'description' => $j[8], 'responsibilities' => $j[9], 'requirements' => $j[10], 'benefits' => $j[11],
            'status' => 'active', 'is_demo' => 1, 'created_at' => $now, 'updated_at' => $now]);
    }
}
