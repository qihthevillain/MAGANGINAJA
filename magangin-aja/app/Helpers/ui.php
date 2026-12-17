<?php
// Potongan tampilan yang dipakai berulang (lencana status, kartu lowongan, paginasi, dll.).

function icon(string $name, string $class = ''): string
{
    static $set = null;
    $set ??= require __DIR__ . '/icons.php';
    $inner = $set[$name] ?? $set['circle-help'];
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
}

const APP_STATUS = [
    'menunggu_review'       => ['Menunggu Review', 'amber'],
    'sedang_ditinjau'       => ['Sedang Ditinjau', 'blue'],
    'lolos_administrasi'    => ['Lolos Seleksi Administrasi', 'violet'],
    'interview_dijadwalkan' => ['Interview Dijadwalkan', 'indigo'],
    'proses_seleksi'        => ['Sedang Dalam Proses Seleksi', 'cyan'],
    'diterima'              => ['Diterima', 'green'],
    'ditolak'               => ['Ditolak', 'red'],
];

function status_label(string $status): string
{
    return APP_STATUS[$status][0] ?? $status;
}

function status_badge(string $status): string
{
    [$label, $tone] = APP_STATUS[$status] ?? [$status, 'gray'];
    return '<span class="badge badge-' . $tone . '">' . e($label) . '</span>';
}

function work_type_badge(string $type): string
{
    $map = ['remote' => ['Remote', 'green'], 'hybrid' => ['Hybrid', 'blue'], 'onsite' => ['Onsite', 'amber']];
    [$label, $tone] = $map[$type] ?? [$type, 'gray'];
    return '<span class="badge badge-' . $tone . '">' . e($label) . '</span>';
}

function internship_status_badge(string $status): string
{
    $map = ['active' => ['Aktif', 'green'], 'inactive' => ['Nonaktif', 'gray'], 'archived' => ['Diarsipkan', 'red']];
    [$label, $tone] = $map[$status] ?? [$status, 'gray'];
    return '<span class="badge badge-' . $tone . '">' . e($label) . '</span>';
}

function company_logo(array $company, string $size = 'md'): string
{
    $name = $company['name'] ?? ($company['company_name'] ?? '?');
    $logo = $company['logo'] ?? ($company['company_logo'] ?? null);
    if ($logo) {
        return '<img class="logo-box logo-' . $size . '" src="' . e(asset('uploads/logos/' . $logo)) . '" alt="Logo ' . e($name) . '">';
    }
    $tint = abs(crc32($name)) % 5;
    return '<span class="logo-box logo-' . $size . ' tint-' . $tint . '" aria-hidden="true">' . e(initials($name)) . '</span>';
}

function avatar(array $user, string $size = 'md'): string
{
    if (!empty($user['avatar'])) {
        return '<img class="avatar avatar-' . $size . '" src="' . e(asset('uploads/avatars/' . $user['avatar'])) . '" alt="">';
    }
    return '<span class="avatar avatar-' . $size . '" aria-hidden="true">' . e(initials($user['name'] ?? '?')) . '</span>';
}

function deadline_label(string $deadline, bool $withDate = true): string
{
    $days = days_between(today(), $deadline);
    $cls = $days < 0 ? 'is-closed' : ($days <= 7 ? 'is-urgent' : '');
    return '<span class="deadline ' . $cls . '">' . icon('calendar-clock')
        . ($withDate ? '<span>' . e(format_date($deadline)) . '</span><span aria-hidden="true">&middot;</span>' : '')
        . '<span>' . e(deadline_text($days)) . '</span></span>';
}

/** Kartu lowongan. $i berisi kolom internships + company_name/company_logo. */
function internship_card(array $i): string
{
    $days = days_between(today(), $i['deadline']);
    $closed = $days < 0;
    $href = e(url('internship.php?id=' . (int)$i['id']));
    $h = '<a class="card job-card' . ($closed ? ' is-closed' : '') . '" href="' . $href . '">';
    $h .= '<div class="job-head">' . company_logo(['name' => $i['company_name'], 'logo' => $i['company_logo'] ?? null]);
    $h .= '<div class="job-title"><p class="muted small">' . e($i['company_name']) . '</p><h3>' . e($i['title']) . '</h3></div></div>';
    $h .= '<ul class="job-meta"><li>' . icon('map-pin') . e($i['location']) . '</li><li>' . icon('tag') . e($i['category']) . '</li><li>' . icon('clock') . (int)$i['duration_months'] . ' bulan</li></ul>';
    $h .= '<div class="row gap-sm wrap">' . work_type_badge($i['work_type']) . ($closed ? '<span class="badge badge-gray">Ditutup</span>' : '') . '</div>';
    $h .= '<div class="job-foot">' . deadline_label($i['deadline'], false) . '<span class="link-strong">Lihat detail ' . icon('arrow-right') . '</span></div></a>';
    return $h;
}

function internship_row(array $i): string
{
    $href = e(url('internship.php?id=' . (int)$i['id']));
    return '<a class="card row-card" href="' . $href . '">' . company_logo(['name' => $i['company_name'], 'logo' => $i['company_logo'] ?? null], 'sm')
        . '<div class="grow min-0"><h3 class="truncate">' . e($i['title']) . '</h3><p class="muted small truncate">' . e($i['company_name']) . ' &middot; ' . e($i['location']) . '</p></div>'
        . '<div class="row-side">' . work_type_badge($i['work_type']) . deadline_label($i['deadline'], false) . '</div>' . icon('chevron-right', 'muted') . '</a>';
}

function empty_state(string $title, string $message = '', string $actionHtml = '', string $ic = 'inbox'): string
{
    return '<div class="empty"><span class="empty-icon">' . icon($ic) . '</span><h3>' . e($title) . '</h3>'
        . ($message !== '' ? '<p>' . e($message) . '</p>' : '') . ($actionHtml !== '' ? '<div class="mt">' . $actionHtml . '</div>' : '') . '</div>';
}

function stat_card(string $label, $value, string $ic, string $tone = 'violet', ?string $href = null): string
{
    $inner = '<span class="stat-icon tone-' . $tone . '">' . icon($ic) . '</span><div><p class="stat-value">' . e(number_format((int)$value, 0, ',', '.')) . '</p><p class="stat-label">' . e($label) . '</p></div>';
    return $href ? '<a class="card stat" href="' . e($href) . '">' . $inner . '</a>' : '<div class="card stat">' . $inner . '</div>';
}

function pagination(array $p): string
{
    if ($p['pages'] <= 1) return '';
    $cur = $p['page'];
    $nums = array_unique(array_filter([1, $p['pages'], $cur - 1, $cur, $cur + 1], fn($n) => $n >= 1 && $n <= $p['pages']));
    sort($nums);
    $h = '<nav class="pagination" aria-label="Halaman">';
    $btn = fn($n, $label, $dis = false, $active = false) => $dis
        ? '<span class="page-btn is-disabled">' . $label . '</span>'
        : '<a class="page-btn' . ($active ? ' is-active' : '') . '" href="' . e(with_query(['page' => $n > 1 ? $n : null])) . '"' . ($active ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    $h .= $btn($cur - 1, icon('chevron-left'), $cur <= 1);
    $prev = 0;
    foreach ($nums as $n) {
        if ($prev && $n - $prev > 1) $h .= '<span class="page-gap">&hellip;</span>';
        $h .= $btn($n, (string)$n, false, $n === $cur);
        $prev = $n;
    }
    $h .= $btn($cur + 1, icon('chevron-right'), $cur >= $p['pages']);
    return $h . '</nav>';
}

function select_options(array $options, $selected, bool $assoc = false): string
{
    $h = '';
    foreach ($options as $k => $v) {
        $value = $assoc ? $k : $v;
        $h .= '<option value="' . e($value) . '"' . ((string)$value === (string)$selected ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return $h;
}

/** Notifikasi (flash) untuk ditampilkan di bagian atas halaman. */
function render_flashes(): string
{
    $h = '';
    foreach (pull_flashes() as $f) {
        $ic = $f['type'] === 'success' ? 'check-circle-2' : ($f['type'] === 'error' ? 'alert-circle' : 'info');
        $h .= '<div class="alert alert-' . e($f['type']) . '" role="' . ($f['type'] === 'error' ? 'alert' : 'status') . '">' . icon($ic) . '<span>' . e($f['message']) . '</span></div>';
    }
    return $h;
}

function field_error(string $key): string
{
    $m = error_for($key);
    return $m ? '<p class="field-error" id="err-' . e($key) . '" role="alert">' . e($m) . '</p>' : '';
}

function csv_cell($v): string
{
    $s = (string)$v;
    // Cegah "CSV injection": sel yang diawali = + - @ dianggap rumus oleh Excel
    if ($s !== '' && strpbrk($s[0], "=+-@\t\r") !== false) $s = "'" . $s;
    return '"' . str_replace('"', '""', $s) . '"';
}


// ---------- penjelasan status lamaran (untuk mahasiswa) ----------
const STATUS_INFO = [
    'menunggu_review' => ['Lamaranmu sudah masuk dan menunggu giliran dibaca admin.', 'Tidak ada yang perlu dilakukan. Pastikan nomor telepon di profilmu benar dan cek notifikasi secara berkala.'],
    'sedang_ditinjau' => ['Admin sedang membaca CV, portofolio, dan motivasimu.', 'Cukup tunggu. Kamu tetap bisa melamar lowongan lain.'],
    'lolos_administrasi' => ['Berkasmu memenuhi syarat dasar (seleksi administrasi = pemeriksaan kelengkapan dan kecocokan berkas).', 'Pantau terus: tahap berikutnya biasanya interview atau proses seleksi lanjutan.'],
    'interview_dijadwalkan' => ['Kamu diundang interview. Tanggal, jam, dan link/alamat ada di bagian Interview.', 'Catat jadwalnya, siapkan diri, dan hadir tepat waktu. Kalau berhalangan, hubungi admin lewat email kontak.'],
    'proses_seleksi' => ['Kamu masih dalam proses seleksi lanjutan (mis. tes atau penilaian akhir).', 'Tunggu kabar berikutnya. Notifikasi akan muncul saat ada perubahan.'],
    'diterima' => ['Selamat, kamu diterima!', 'Baca catatan dari admin pada riwayat status, lalu ikuti instruksi berikutnya.'],
    'ditolak' => ['Kali ini lamaranmu belum berhasil.', 'Jangan menyerah: perbarui CV-mu dan coba lowongan lain.'],
];
const STATUS_FLOW = ['menunggu_review', 'sedang_ditinjau', 'lolos_administrasi', 'interview_dijadwalkan', 'proses_seleksi', 'diterima'];

/** Penjelasan singkat sebuah status: [arti, tindakan]. */
function status_info(string $status): array
{
    return STATUS_INFO[$status] ?? ['', ''];
}

/** Progress tracker 6 tahap. Status "ditolak" ditampilkan sebagai tahap terakhir yang gagal. */
function status_tracker(string $status, array $history = []): string
{
    $reached = [];
    foreach ($history as $h) $reached[$h['status']] = true;
    $reached[$status] = true;
    $rejected = $status === 'ditolak';
    $curIdx = array_search($status, STATUS_FLOW, true);
    if ($rejected) { $curIdx = -1; foreach (STATUS_FLOW as $k => $s) if (isset($reached[$s])) $curIdx = $k; }
    $h = '<ol class="tracker" aria-label="Tahapan seleksi">';
    foreach (STATUS_FLOW as $k => $s) {
        $isLast = $k === count(STATUS_FLOW) - 1;
        $label = $isLast && $rejected ? 'Ditolak' : status_label($s);
        $cls = 'tr-step';
        if ($rejected && $k === $curIdx + 1 && !$isLast) $cls .= ' is-fail';
        if ($isLast && $rejected) $cls .= ' is-fail';
        elseif ($k < $curIdx || ($k === $curIdx && !$rejected && $s === 'diterima')) $cls .= ' is-done';
        elseif ($k === $curIdx && !$rejected) $cls .= ' is-current';
        elseif ($rejected && $k <= $curIdx) $cls .= ' is-done';
        $h .= '<li class="' . $cls . '"><span class="tr-dot">' . ($isLast && $rejected ? icon('x') : (strpos($cls, 'is-done') !== false ? icon('check') : ($k + 1))) . '</span><span class="tr-label">' . e($label) . '</span></li>';
    }
    return $h . '</ol>';
}

/** Istilah dengan penjelasan singkat (tooltip, juga terbaca di layar sentuh lewat fokus). */
function term(string $word, string $explain): string
{
    return '<span class="term" tabindex="0" data-tip="' . e($explain) . '">' . e($word) . '</span>';
}

/** Lokasi interview: online = tombol link meeting, tatap muka = alamat + tautan peta. */
function interview_where(array $iv): string
{
    $loc = (string)$iv['location'];
    if ($iv['mode'] === 'online') {
        if (preg_match('#^https?://#i', $loc)) return '<a class="btn btn-sm" target="_blank" rel="noopener noreferrer" href="' . e($loc) . '">' . icon('video') . ' Buka link meeting</a> <span class="small muted break">' . e($loc) . '</span>';
        return '<span>' . icon('video') . ' ' . e($loc) . '</span>';
    }
    return '<span>' . icon('map-pin') . ' ' . e($loc) . '</span> <a class="small" target="_blank" rel="noopener noreferrer" href="' . e('https://www.google.com/maps/search/?api=1&query=' . urlencode($loc)) . '">Lihat di peta</a>';
}

/** Kotak penjelasan singkat di bagian atas halaman. */
function page_intro(string $text): string
{
    return '<div class="intro">' . icon('info') . '<p>' . $text . '</p></div>';
}

/** Petunjuk di bawah kolom formulir. */
function hint(string $text): string
{
    return '<span class="hint">' . e($text) . '</span>';
}


/** Daftar pemeriksaan kesiapan sebelum situs dipublikasikan: [label, ok, saran]. */
function readiness_checks(): array
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $local = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1', '::1'], true);
    $email = \App\Models\Setting::get('contact_email', (string)config('contact_email'));
    $demo = (int)\App\Core\Database::value('SELECT (SELECT COUNT(*) FROM internships WHERE is_demo = 1) + (SELECT COUNT(*) FROM companies WHERE is_demo = 1)');
    $dbCfg = config('db');
    return [
        ['Email kontak sudah diganti dari contoh', !preg_match('/\.example$|@example\./i', $email), 'Ubah di Pengaturan → Email kontak dengan email resmi yang benar-benar kamu baca.'],
        ['Data demo sudah dihapus', $demo === 0, 'Ada ' . $demo . ' data demo. Hapus lewat tombol “Hapus data demo” di Pengaturan.'],
        ['Situs diakses lewat HTTPS', $https || $local, 'Pasang sertifikat SSL di hosting dan buka situs lewat https://.'],
        ['Mode debug mati', !config('debug'), 'Set debug = false di config/config.local.php agar detail error tidak tampil.'],
        ['Database tidak memakai root tanpa password', $local || !(($dbCfg['user'] ?? '') === 'root' && ($dbCfg['pass'] ?? '') === ''), 'Buat user database khusus dengan password kuat untuk produksi.'],
    ];
}
