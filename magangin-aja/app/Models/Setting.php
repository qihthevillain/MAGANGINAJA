<?php
namespace App\Models;

use App\Core\Database as DB;

class Setting
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (DB::all('SELECT skey, svalue FROM settings') as $r) self::$cache[$r['skey']] = $r['svalue'];
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        return self::all()[$key] ?? $default;
    }

    public static function set(string $key, string $value): void
    {
        if (DB::value('SELECT 1 FROM settings WHERE skey = ?', [$key]) !== null) DB::update('settings', ['svalue' => $value], 'skey = ?', [$key]);
        else DB::insert('settings', ['skey' => $key, 'svalue' => $value]);
        self::$cache = null;
    }
}
