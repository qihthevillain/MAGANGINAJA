<?php
namespace App\Models;

use App\Core\Database as DB;

class Notification
{
    public static function create(int $userId, string $title, string $message, ?string $link = null, ?string $refKey = null): void
    {
        if ($refKey !== null && DB::value('SELECT 1 FROM notifications WHERE user_id = ? AND ref_key = ?', [$userId, $refKey])) return;
        DB::insert('notifications', ['user_id' => $userId, 'title' => $title, 'message' => mb_substr($message, 0, 500), 'link' => $link, 'is_read' => 0, 'ref_key' => $refKey, 'created_at' => now()]);
    }

    public static function notifyAdmins(string $title, string $message, ?string $link = null): void
    {
        foreach (DB::all("SELECT id FROM users WHERE role = 'admin' AND is_active = 1") as $a) {
            self::create((int)$a['id'], $title, $message, $link);
        }
    }

    public static function unreadCount(int $userId): int
    {
        return (int)DB::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    public static function latest(int $userId, int $limit = 6): array
    {
        return DB::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ' . (int)$limit, [$userId]);
    }

    public static function count(int $userId): int
    {
        return (int)DB::value('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$userId]);
    }

    public static function page(int $userId, int $limit, int $offset): array
    {
        return DB::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset, [$userId]);
    }

    public static function markRead(int $userId, int $id): ?array
    {
        $n = DB::one('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [$id, $userId]);
        if ($n) DB::exec('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [$id, $userId]);
        return $n;
    }

    public static function markAllRead(int $userId): void
    {
        DB::exec('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    /** Pengingat otomatis: interview besok (dibuat sekali per item). */
    public static function generateReminders(int $userId): void
    {
        $tomorrowStart = today(1) . ' 00:00:00';
        $tomorrowEnd = today(1) . ' 23:59:59';
        $ivs = DB::all("SELECT iv.id, iv.scheduled_at, i.title FROM interviews iv JOIN applications a ON a.id = iv.application_id JOIN internships i ON i.id = a.internship_id
                        WHERE a.user_id = ? AND iv.status = 'scheduled' AND iv.scheduled_at >= ? AND iv.scheduled_at <= ?", [$userId, $tomorrowStart, $tomorrowEnd]);
        foreach ($ivs as $iv) {
            self::create($userId, 'Interview besok', 'Interview untuk ' . $iv['title'] . ' dijadwalkan ' . format_datetime($iv['scheduled_at']) . '.', 'user/interviews.php', 'iv-remind-' . $iv['id'] . '-' . substr($iv['scheduled_at'], 0, 16));
        }
    }
}
