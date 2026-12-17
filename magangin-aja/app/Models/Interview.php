<?php
namespace App\Models;

use App\Core\Database as DB;

class Interview
{
    public const MODES = ['online' => 'Online', 'offline' => 'Tatap muka'];
    public const STATUSES = ['scheduled' => 'Terjadwal', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'];

    private const SELECT = 'SELECT iv.*, a.user_id, a.status app_status, i.title, c.name company_name, c.contact_name company_contact_name, c.contact_email company_contact_email, c.contact_phone company_contact_phone, u.name user_name, u.email user_email
        FROM interviews iv JOIN applications a ON a.id = iv.application_id JOIN internships i ON i.id = a.internship_id JOIN companies c ON c.id = i.company_id JOIN users u ON u.id = a.user_id';

    public static function find(int $id): ?array
    {
        return DB::one(self::SELECT . ' WHERE iv.id = ?', [$id]);
    }

    public static function forApplication(int $appId): array
    {
        return DB::all(self::SELECT . ' WHERE iv.application_id = ? ORDER BY iv.scheduled_at DESC', [$appId]);
    }

    public static function forUser(int $userId): array
    {
        return DB::all(self::SELECT . ' WHERE a.user_id = ? ORDER BY iv.scheduled_at ASC', [$userId]);
    }

    public static function upcomingForUser(int $userId, int $limit = 3): array
    {
        return DB::all(self::SELECT . " WHERE a.user_id = ? AND iv.status = 'scheduled' AND iv.scheduled_at >= ? ORDER BY iv.scheduled_at ASC LIMIT " . (int)$limit, [$userId, now()]);
    }

    public static function all(string $status = ''): array
    {
        $p = [];
        $w = '';
        if ($status !== '') { $w = ' WHERE iv.status = ?'; $p[] = $status; }
        return DB::all(self::SELECT . $w . ' ORDER BY iv.scheduled_at DESC', $p);
    }

    public static function upcomingCount(): int
    {
        return (int)DB::value("SELECT COUNT(*) FROM interviews WHERE status = 'scheduled' AND scheduled_at >= ?", [now()]);
    }

    public static function schedule(array $app, string $when, string $mode, string $location, string $notes, int $adminId, ?int $interviewId = null): int
    {
        return DB::transaction(function () use ($app, $when, $mode, $location, $notes, $adminId, $interviewId) {
            $data = ['scheduled_at' => $when, 'mode' => $mode, 'location' => $location, 'notes' => $notes !== '' ? $notes : null, 'status' => 'scheduled', 'updated_at' => now()];
            if ($interviewId) { DB::update('interviews', $data, 'id = ?', [$interviewId]); $id = $interviewId; $verb = 'dijadwalkan ulang'; }
            else { $data['application_id'] = $app['id']; $data['created_at'] = now(); $id = DB::insert('interviews', $data); $verb = 'dijadwalkan'; }

            if ($app['status'] !== 'interview_dijadwalkan') {
                DB::update('applications', ['status' => 'interview_dijadwalkan', 'updated_at' => now()], 'id = ?', [$app['id']]);
            }
            DB::insert('application_history', ['application_id' => $app['id'], 'status' => 'interview_dijadwalkan', 'note' => 'Interview ' . $verb . ': ' . format_datetime($when) . ' (' . self::MODES[$mode] . ')', 'changed_by' => $adminId, 'created_at' => now()]);
            Notification::create((int)$app['user_id'], 'Interview ' . $verb, $app['title'] . ' di ' . $app['company_name'] . ' — ' . format_datetime($when) . ' (' . self::MODES[$mode] . ').', 'user/application.php?id=' . $app['id']);
            Activity::log($adminId, 'interview', 'Interview ' . $verb . ': ' . $app['user_name'] . ' / ' . $app['title']);
            return $id;
        });
    }

    public static function setStatus(array $iv, string $status, int $adminId): void
    {
        DB::transaction(function () use ($iv, $status, $adminId) {
            DB::update('interviews', ['status' => $status, 'updated_at' => now()], 'id = ?', [$iv['id']]);
            $note = $status === 'done' ? 'Interview selesai (' . format_datetime($iv['scheduled_at']) . ').' : 'Interview dibatalkan (' . format_datetime($iv['scheduled_at']) . ').';
            $cur = $iv['app_status'];
            $newStatus = $cur;
            // Jika tidak ada interview terjadwal lain, status lamaran tidak boleh tetap "Interview Dijadwalkan".
            $other = (int)DB::value("SELECT COUNT(*) FROM interviews WHERE application_id = ? AND status = 'scheduled' AND id <> ?", [$iv['application_id'], $iv['id']]);
            if ($cur === 'interview_dijadwalkan' && $other === 0) {
                $newStatus = $status === 'done' ? 'proses_seleksi' : 'lolos_administrasi';
                DB::update('applications', ['status' => $newStatus, 'updated_at' => now()], 'id = ?', [$iv['application_id']]);
            }
            DB::insert('application_history', ['application_id' => $iv['application_id'], 'status' => $newStatus, 'note' => $note, 'changed_by' => $adminId, 'created_at' => now()]);
            if ($status === 'cancelled') {
                Notification::create((int)$iv['user_id'], 'Interview dibatalkan', 'Interview untuk ' . $iv['title'] . ' di ' . $iv['company_name'] . ' dibatalkan. Admin akan menghubungi kamu bila ada jadwal baru.', 'user/application.php?id=' . $iv['application_id']);
            }
            Activity::log($adminId, 'interview', 'Interview ' . (self::STATUSES[$status] ?? $status) . ': ' . $iv['user_name']);
        });
    }

    /** Validasi isian jadwal. Mengembalikan [kolom => pesan]. */
    public static function validate(array $d, bool $appFinal = false): array
    {
        $e = [];
        $ts = strtotime(str_replace('T', ' ', $d['when'] ?? ''));
        if (($d['when'] ?? '') === '') $e['when'] = 'Tanggal dan jam wajib diisi.';
        elseif (!$ts) $e['when'] = 'Format tanggal/jam tidak valid.';
        elseif ($ts < time() + 300) $e['when'] = 'Waktu interview harus di masa depan (minimal 5 menit dari sekarang).';
        if (!isset(self::MODES[$d['mode'] ?? ''])) $e['mode'] = 'Pilih mode interview.';
        $loc = (string)($d['location'] ?? '');
        if ($loc === '') $e['location'] = (($d['mode'] ?? '') === 'online') ? 'Link meeting wajib diisi.' : 'Alamat lokasi wajib diisi.';
        elseif (mb_strlen($loc) > 255) $e['location'] = 'Maksimal 255 karakter.';
        elseif (($d['mode'] ?? '') === 'online' && !preg_match('#^https?://\S+$#i', $loc)) $e['location'] = 'Untuk interview online, isi dengan link lengkap yang diawali https:// (mis. link Google Meet / Zoom).';
        elseif (($d['mode'] ?? '') === 'offline' && mb_strlen($loc) < 8) $e['location'] = 'Tulis alamat lengkap supaya pelamar tidak tersesat.';
        if (mb_strlen($d['notes'] ?? '') > 500) $e['notes'] = 'Catatan maksimal 500 karakter.';
        if ($appFinal) $e['when'] = 'Lamaran ini sudah final; tidak bisa dijadwalkan interview.';
        return $e;
    }
}
