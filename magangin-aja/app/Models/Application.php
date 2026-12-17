<?php
namespace App\Models;

use App\Core\Database as DB;

class Application
{
    private const SELECT = 'SELECT a.*, i.title, i.location, i.work_type, i.deadline, i.duration_months, i.category, i.company_id, c.name company_name, c.logo company_logo,
        u.name user_name, u.email user_email, u.phone user_phone, u.university user_university, u.major user_major, u.graduation_year user_grad, u.bio user_bio,
        c.contact_name company_contact_name, c.contact_email company_contact_email, c.contact_phone company_contact_phone
        FROM applications a JOIN internships i ON i.id = a.internship_id JOIN companies c ON c.id = i.company_id JOIN users u ON u.id = a.user_id';

    public static function find(int $id): ?array
    {
        return DB::one(self::SELECT . ' WHERE a.id = ?', [$id]);
    }

    public static function findForUser(int $id, int $userId): ?array
    {
        return DB::one(self::SELECT . ' WHERE a.id = ? AND a.user_id = ?', [$id, $userId]);
    }

    public static function existing(int $userId, int $internshipId): ?array
    {
        return DB::one('SELECT * FROM applications WHERE user_id = ? AND internship_id = ?', [$userId, $internshipId]);
    }

    public static function submit(array $user, array $internship, string $motivation, array $cv, ?array $portfolio, ?array $extra): int
    {
        return DB::transaction(function () use ($user, $internship, $motivation, $cv, $portfolio, $extra) {
            $id = DB::insert('applications', [
                'user_id' => $user['id'], 'internship_id' => $internship['id'], 'status' => 'menunggu_review', 'motivation' => $motivation !== '' ? $motivation : null,
                'cv_file' => $cv[0], 'cv_original' => $cv[1],
                'portfolio_file' => $portfolio[0] ?? null, 'portfolio_original' => $portfolio[1] ?? null,
                'extra_file' => $extra[0] ?? null, 'extra_original' => $extra[1] ?? null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::insert('application_history', ['application_id' => $id, 'status' => 'menunggu_review', 'note' => 'Lamaran dikirim.', 'changed_by' => $user['id'], 'created_at' => now()]);
            Notification::create((int)$user['id'], 'Lamaran terkirim', 'Lamaran kamu untuk ' . $internship['title'] . ' di ' . $internship['company_name'] . ' berhasil dikirim.', 'user/application.php?id=' . $id);
            Notification::notifyAdmins('Pelamar baru', $user['name'] . ' melamar ' . $internship['title'] . '.', 'admin/application.php?id=' . $id);
            Activity::log((int)$user['id'], 'apply', 'Melamar: ' . $internship['title']);
            return $id;
        });
    }

    public static function history(int $id): array
    {
        return DB::all('SELECT h.*, u.name changer FROM application_history h LEFT JOIN users u ON u.id = h.changed_by WHERE h.application_id = ? ORDER BY h.id DESC', [$id]);
    }

    public static function changeStatus(array $app, string $status, string $note, int $adminId): void
    {
        DB::transaction(function () use ($app, $status, $note, $adminId) {
            DB::update('applications', ['status' => $status, 'updated_at' => now()], 'id = ?', [$app['id']]);
            // Keputusan akhir: jadwal interview yang masih terbuka otomatis dibatalkan agar tidak membingungkan pelamar.
            if (in_array($status, ['diterima', 'ditolak'], true)) {
                DB::exec("UPDATE interviews SET status = 'cancelled', updated_at = ? WHERE application_id = ? AND status = 'scheduled'", [now(), $app['id']]);
            }
            DB::insert('application_history', ['application_id' => $app['id'], 'status' => $status, 'note' => $note !== '' ? $note : null, 'changed_by' => $adminId, 'created_at' => now()]);
            Notification::create((int)$app['user_id'], 'Status lamaran diperbarui', $app['title'] . ' di ' . $app['company_name'] . ': ' . status_label($status) . ($note !== '' ? '. Catatan: ' . $note : '.'), 'user/application.php?id=' . $app['id']);
            Activity::log($adminId, 'status', $app['user_name'] . ' → ' . status_label($status) . ' (' . $app['title'] . ')');
        });
    }

    public static function saveAdminNote(int $id, string $note): void
    {
        DB::update('applications', ['admin_note' => $note !== '' ? $note : null, 'updated_at' => now()], 'id = ?', [$id]);
    }

    public static function countByStatusForUser(int $userId): array
    {
        $out = array_fill_keys(array_keys(APP_STATUS), 0);
        foreach (DB::all('SELECT status, COUNT(*) n FROM applications WHERE user_id = ? GROUP BY status', [$userId]) as $r) $out[$r['status']] = (int)$r['n'];
        return $out;
    }

    public static function forUser(int $userId, string $status = '', int $limit = 100, int $offset = 0): array
    {
        $p = [$userId];
        $w = ' WHERE a.user_id = ?';
        if ($status !== '') { $w .= ' AND a.status = ?'; $p[] = $status; }
        return DB::all(self::SELECT . $w . ' ORDER BY a.id DESC LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset, $p);
    }

    public static function countForUser(int $userId, string $status = ''): int
    {
        $p = [$userId];
        $w = '';
        if ($status !== '') { $w = ' AND status = ?'; $p[] = $status; }
        return (int)DB::value('SELECT COUNT(*) FROM applications WHERE user_id = ?' . $w, $p);
    }

    private static function adminWhere(array $f, array &$p): string
    {
        $w = ' WHERE 1=1';
        if (!empty($f['status'])) { $w .= ' AND a.status = ?'; $p[] = $f['status']; }
        if (!empty($f['from'])) { $w .= ' AND a.created_at >= ?'; $p[] = $f['from'] . ' 00:00:00'; }
        if (!empty($f['to'])) { $w .= ' AND a.created_at <= ?'; $p[] = $f['to'] . ' 23:59:59'; }
        if (!empty($f['internship_id'])) { $w .= ' AND a.internship_id = ?'; $p[] = (int)$f['internship_id']; }
        if (!empty($f['statuses'])) { $w .= ' AND a.status IN (' . implode(',', array_fill(0, count($f['statuses']), '?')) . ')'; array_push($p, ...$f['statuses']); }
        if (!empty($f['q'])) {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $w .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.university LIKE ? OR u.major LIKE ? OR i.title LIKE ?)';
            array_push($p, $like, $like, $like, $like, $like);
        }
        return $w;
    }

    public static function countAdmin(array $f): int
    {
        $p = [];
        $w = self::adminWhere($f, $p);
        return (int)DB::value('SELECT COUNT(*) FROM applications a JOIN internships i ON i.id = a.internship_id JOIN users u ON u.id = a.user_id' . $w, $p);
    }

    public static function searchAdmin(array $f, int $limit, int $offset): array
    {
        $p = [];
        $w = self::adminWhere($f, $p);
        return DB::all(self::SELECT . $w . ' ORDER BY a.id DESC LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset, $p);
    }

    public static function countByStatus(): array
    {
        $out = array_fill_keys(array_keys(APP_STATUS), 0);
        foreach (DB::all('SELECT status, COUNT(*) n FROM applications GROUP BY status') as $r) $out[$r['status']] = (int)$r['n'];
        return $out;
    }

    public static function recent(int $limit = 6): array
    {
        return DB::all(self::SELECT . ' ORDER BY a.id DESC LIMIT ' . (int)$limit);
    }

    /** Jumlah lamaran per bulan (6 bulan terakhir) — dihitung di PHP agar portabel MySQL/SQLite. */
    public static function monthlyCounts(int $months = 6): array
    {
        $out = [];
        for ($k = $months - 1; $k >= 0; $k--) {
            $t = strtotime(date('Y-m-01') . " -$k month");
            $out[date('Y-m', $t)] = ['label' => mb_substr(BULAN[(int)date('n', $t)], 0, 3), 'n' => 0];
        }
        $since = date('Y-m-01 00:00:00', strtotime(date('Y-m-01') . ' -' . ($months - 1) . ' month'));
        foreach (DB::all('SELECT created_at FROM applications WHERE created_at >= ?', [$since]) as $r) {
            $key = substr($r['created_at'], 0, 7);
            if (isset($out[$key])) $out[$key]['n']++;
        }
        return array_values($out);
    }

    public static function topInternships(int $limit = 5): array
    {
        return DB::all('SELECT i.id, i.title, c.name company_name, COUNT(a.id) n FROM applications a JOIN internships i ON i.id = a.internship_id JOIN companies c ON c.id = i.company_id GROUP BY i.id, i.title, c.name ORDER BY n DESC, i.id DESC LIMIT ' . (int)$limit);
    }
}
