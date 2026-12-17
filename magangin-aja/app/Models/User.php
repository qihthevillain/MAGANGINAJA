<?php
namespace App\Models;

use App\Core\Database as DB;

class User
{
    public static function find(int $id): ?array
    {
        return DB::one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function findByEmail(string $email): ?array
    {
        return DB::one('SELECT * FROM users WHERE email = ?', [strtolower(trim($email))]);
    }

    public static function emailTaken(string $email, int $exceptId = 0): bool
    {
        return (bool)DB::value('SELECT 1 FROM users WHERE email = ? AND id <> ?', [strtolower(trim($email)), $exceptId]);
    }

    public static function create(array $d, string $role = 'user'): int
    {
        return DB::insert('users', [
            'name' => $d['name'], 'email' => strtolower(trim($d['email'])),
            'password_hash' => password_hash($d['password'], PASSWORD_DEFAULT),
            'role' => $role, 'phone' => $d['phone'] ?? null, 'university' => $d['university'] ?? null,
            'major' => $d['major'] ?? null, 'graduation_year' => ($d['graduation_year'] ?? '') !== '' ? (int)$d['graduation_year'] : null,
            'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function update(int $id, array $d): void
    {
        $d['updated_at'] = now();
        DB::update('users', $d, 'id = ?', [$id]);
    }

    public static function setPassword(int $id, string $password): void
    {
        self::update($id, ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
    }

    /** Kelengkapan profil dalam persen (untuk ditampilkan di dashboard). */
    public static function completeness(array $u): array
    {
        $checks = [
            'Nomor telepon' => !empty($u['phone']), 'Universitas' => !empty($u['university']), 'Jurusan' => !empty($u['major']),
            'Tahun lulus' => !empty($u['graduation_year']), 'Bio singkat' => !empty($u['bio']), 'CV utama' => !empty($u['cv_file']),
        ];
        $done = count(array_filter($checks));
        return ['percent' => (int)round($done / count($checks) * 100), 'missing' => array_keys(array_filter($checks, fn($v) => !$v))];
    }

    private static function filterSql(string $q, string $role, string $status, array &$p): string
    {
        $w = ' WHERE 1=1';
        if ($q !== '') { $w .= ' AND (name LIKE ? OR email LIKE ? OR university LIKE ?)'; $like = '%' . addcslashes($q, '%_\\') . '%'; array_push($p, $like, $like, $like); }
        if (in_array($role, ['user', 'admin'], true)) { $w .= ' AND role = ?'; $p[] = $role; }
        if ($status === 'active') $w .= ' AND is_active = 1';
        if ($status === 'inactive') $w .= ' AND is_active = 0';
        return $w;
    }

    public static function count(string $q = '', string $role = '', string $status = ''): int
    {
        $p = [];
        $w = self::filterSql($q, $role, $status, $p);
        return (int)DB::value('SELECT COUNT(*) FROM users' . $w, $p);
    }

    public static function search(string $q, string $role, string $status, int $limit, int $offset): array
    {
        $p = [];
        $w = self::filterSql($q, $role, $status, $p);
        return DB::all('SELECT u.*, (SELECT COUNT(*) FROM applications a WHERE a.user_id = u.id) app_count FROM users u' . str_replace(['name', 'email', 'university', 'role', 'is_active'], ['u.name', 'u.email', 'u.university', 'u.role', 'u.is_active'], $w) . ' ORDER BY u.id DESC LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset, $p);
    }

    public static function activeAdminCount(): int
    {
        return (int)DB::value("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1");
    }
}
