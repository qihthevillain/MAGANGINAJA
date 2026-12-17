<?php
namespace App\Models;

use App\Core\Database as DB;

class Activity
{
    public static function log(?int $userId, string $action, string $detail = ''): void
    {
        DB::insert('activity_log', ['user_id' => $userId, 'action' => $action, 'detail' => mb_substr($detail, 0, 300), 'created_at' => now()]);
    }

    public static function latest(int $limit = 20): array
    {
        return DB::all('SELECT l.*, u.name user_name FROM activity_log l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT ' . (int)$limit);
    }
}
