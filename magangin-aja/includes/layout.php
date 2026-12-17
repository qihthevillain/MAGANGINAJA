<?php
// Kerangka halaman: page_begin() & page_end(). Layout: public | auth | user | admin
use App\Core\Auth;
use App\Models\Notification;

const USER_NAV = [
    ['index.php', 'Dashboard', 'layout-dashboard', 'dashboard'],
    ['search.php', 'Cari Magang', 'search', 'search'],
    ['applications.php', 'Lamaran Saya', 'briefcase', 'applications'],
    ['interviews.php', 'Jadwal Interview', 'calendar-clock', 'interviews'],
    ['documents.php', 'CV & Dokumen', 'file-text', 'documents'],
    ['profile.php', 'Profil', 'user', 'profile'],
    ['settings.php', 'Pengaturan', 'settings', 'settings'],
    ['guide.php', 'Panduan & Bantuan', 'circle-help', 'guide'],
];
const ADMIN_NAV = [
    ['index.php', 'Dashboard', 'layout-dashboard', 'dashboard'],
    ['internships.php', 'Manajemen Lowongan', 'briefcase', 'internships'],
    ['companies.php', 'Data Perusahaan', 'building-2', 'companies'],
    ['applicants.php', 'Data Pelamar', 'users', 'applicants'],
    ['selection.php', 'Manajemen Seleksi', 'list-checks', 'selection'],
    ['interviews.php', 'Jadwal Interview', 'calendar-clock', 'interviews'],
    ['users.php', 'Data Pengguna', 'user-round', 'users'],
    ['reports.php', 'Laporan', 'bar-chart-3', 'reports'],
    ['settings.php', 'Pengaturan', 'settings', 'settings'],
    ['guide.php', 'Panduan Admin', 'circle-help', 'guide'],
];

function page_head(string $title, string $bodyClass = '', string $desc = ''): void
{
    $app = config('app_name');
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title !== '' ? $title . ' — ' . $app : $app . ' — Platform Magang untuk Mahasiswa & Fresh Graduate') . '</title>';
    echo '<meta name="description" content="' . e($desc !== '' ? $desc : 'Cari, lamar, dan pantau magang impianmu dalam satu platform.') . '">';
    echo '<link rel="icon" href="' . e(asset('img/logo.png')) . '">';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&display=swap">';
    foreach (['base', 'components', 'layout'] as $css) echo '<link rel="stylesheet" href="' . e(asset('css/' . $css . '.css')) . '?v=2">';
    echo '</head><body class="' . e($bodyClass) . '">';
}

function page_begin(array $o = []): void
{
    $o += ['title' => '', 'layout' => 'public', 'active' => '', 'heading' => null, 'intro' => '', 'desc' => ''];
    $GLOBALS['__layout'] = $o['layout'];
    page_head($o['title'], 'layout-' . $o['layout'], $o['desc']);
    switch ($o['layout']) {
        case 'public': include __DIR__ . '/partials/public_header.php'; echo '<main id="main">'; break;
        case 'auth': echo '<main id="main">'; break;
        default:
            $u = Auth::user();
            $nav = $o['layout'] === 'admin' ? ADMIN_NAV : USER_NAV;
            $prefix = $o['layout'] === 'admin' ? 'admin/' : 'user/';
            include __DIR__ . '/partials/app_shell_start.php';
    }
}

function page_end(): void
{
    $layout = $GLOBALS['__layout'] ?? 'public';
    switch ($layout) {
        case 'public': echo '</main>'; include __DIR__ . '/partials/public_footer.php'; break;
        case 'auth': echo '</main>'; break;
        default: echo '</div></div>'; // .content + .app-main -> penutup .app ada di bawah
             echo '</div>';
    }
    include __DIR__ . '/partials/confirm_dialog.php';
    echo '<script src="' . e(asset('js/app.js')) . '?v=1" defer></script></body></html>';
}
