<?php
require __DIR__ . '/_boot.php';
use App\Models\Interview;

$all = Interview::forUser((int)$user['id']);
$now = now();
$upcoming = array_values(array_filter($all, fn($x) => $x['status'] === 'scheduled' && $x['scheduled_at'] >= $now));
$past = array_reverse(array_values(array_filter($all, fn($x) => !in_array($x, $upcoming, true))));

$render = function (array $iv): string {
    $tone = $iv['status'] === 'scheduled' ? 'indigo' : ($iv['status'] === 'done' ? 'green' : 'gray');
    return '<div class="card row" style="align-items:flex-start"><span class="stat-icon tone-blue">' . icon($iv['mode'] === 'online' ? 'video' : 'map-pin') . '</span><div class="grow min-0">'
        . '<p class="strong">' . e($iv['title']) . '</p><p class="small muted">' . e($iv['company_name']) . '</p>'
        . '<p class="small mt" style="margin-top:8px">' . icon('calendar-clock') . ' ' . e(format_datetime($iv['scheduled_at'])) . '</p>'
        . '<p class="small"><strong>' . e(Interview::MODES[$iv['mode']]) . '</strong></p><p class="small">' . interview_where($iv) . '</p>'
        . ($iv['notes'] ? '<p class="small muted">Catatan: ' . e($iv['notes']) . '</p>' : '')
        . '<div class="contact-company mt"><p class="small"><strong>Kontak perusahaan</strong>' . ($iv['company_contact_name'] ? ' — ' . e($iv['company_contact_name']) : '') . '</p><div class="row gap-sm wrap mt">'
        . ($iv['company_contact_phone'] ? '<a class="btn btn-outline btn-sm" href="https://wa.me/' . e(preg_replace('/\D+/', '', $iv['company_contact_phone'])) . '" target="_blank" rel="noopener noreferrer">WhatsApp HR</a>' : '')
        . ($iv['company_contact_email'] ? '<a class="btn btn-outline btn-sm" href="mailto:' . e($iv['company_contact_email']) . '">Email HR</a>' : '')
        . ((!$iv['company_contact_phone'] && !$iv['company_contact_email']) ? '<span class="small muted">Kontak belum dicantumkan.</span>' : '')
        . '</div></div>'
        . '</div><span class="badge badge-' . $tone . '">' . e(Interview::STATUSES[$iv['status']]) . '</span></div>';
};
page_begin(['layout' => 'user', 'active' => 'interviews', 'title' => 'Jadwal Interview', 'intro' => 'Di sini tampil semua jadwal interview dari lamaranmu. <strong>Online</strong> = lewat link meeting; <strong>Tatap muka</strong> = datang ke alamat yang tertera. Perubahan atau pembatalan jadwal akan muncul di notifikasi.']);
?>
<h2 class="mb">Akan datang</h2>
<?php if (!$upcoming): ?><div class="card"><?= empty_state('Belum ada jadwal interview', 'Jika lamaranmu lolos ke tahap interview, jadwalnya akan muncul di sini dan kamu akan mendapat notifikasi.', '<a class="btn btn-outline" href="' . e(url('user/applications.php')) . '">Lihat lamaranku</a>', 'calendar-clock') ?></div>
<?php else: ?><div class="stack"><?php foreach ($upcoming as $iv) echo $render($iv); ?></div><?php endif; ?>
<?php if ($past): ?><h2 class="mb mt-lg">Riwayat</h2><div class="stack"><?php foreach ($past as $iv) echo $render($iv); ?></div><?php endif; ?>
<?php page_end();
