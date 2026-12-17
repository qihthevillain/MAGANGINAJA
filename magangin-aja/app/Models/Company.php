<?php
namespace App\Models;

use App\Core\Database as DB;

class Company
{
    public static function find(int $id): ?array
    {
        return DB::one('SELECT * FROM companies WHERE id = ?', [$id]);
    }

    public static function options(): array
    {
        return DB::all('SELECT id, name FROM companies ORDER BY name');
    }

    private static function where(string $q, array &$p): string
    {
        if ($q === '') return '';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        array_push($p, $like, $like, $like);
        return ' WHERE (c.name LIKE ? OR c.industry LIKE ? OR c.location LIKE ?)';
    }

    public static function count(string $q = ''): int
    {
        $p = [];
        $w = self::where($q, $p);
        return (int)DB::value('SELECT COUNT(*) FROM companies c' . $w, $p);
    }

    public static function search(string $q, int $limit, int $offset): array
    {
        $p = [];
        $w = self::where($q, $p);
        return DB::all('SELECT c.*, (SELECT COUNT(*) FROM internships i WHERE i.company_id = c.id) job_count FROM companies c' . $w . ' ORDER BY c.name LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset, $p);
    }

    public static function save(?int $id, array $d): int
    {
        $d['updated_at'] = now();
        if ($id) { DB::update('companies', $d, 'id = ?', [$id]); return $id; }
        $d['created_at'] = now();
        return DB::insert('companies', $d);
    }

    public static function jobCount(int $id): int
    {
        return (int)DB::value('SELECT COUNT(*) FROM internships WHERE company_id = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        DB::exec('DELETE FROM companies WHERE id = ?', [$id]);
    }
}
