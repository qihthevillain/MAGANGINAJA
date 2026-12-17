<?php
namespace App\Models;

use App\Core\Database as DB;

class Internship
{
    public const CATEGORIES = ['Teknologi Informasi', 'Desain & Kreatif', 'Marketing & Komunikasi', 'Bisnis & Keuangan', 'Sumber Daya Manusia', 'Operasional & Logistik', 'Data & Analitik', 'Lainnya'];
    public const WORK_TYPES = ['onsite' => 'Onsite', 'hybrid' => 'Hybrid', 'remote' => 'Remote'];
    public const STATUSES = ['active' => 'Aktif', 'inactive' => 'Nonaktif', 'archived' => 'Diarsipkan'];

    private const SELECT = 'SELECT i.*, c.name company_name, c.logo company_logo, c.industry company_industry, c.location company_location, c.website company_website, c.contact_name company_contact_name, c.contact_email company_contact_email, c.contact_phone company_contact_phone, c.description company_description FROM internships i JOIN companies c ON c.id = i.company_id';

    public static function find(int $id): ?array
    {
        return DB::one(self::SELECT . ' WHERE i.id = ?', [$id]);
    }

    /** Filter pencarian publik/admin. Kunci: q, category, location, work_type, duration, status, company_id, open_only, public */
    private static function where(array $f, array &$p): string
    {
        $w = ' WHERE 1=1';
        if (!empty($f['public'])) $w .= " AND i.status = 'active'";
        elseif (!empty($f['status'])) { $w .= ' AND i.status = ?'; $p[] = $f['status']; }
        if (!empty($f['open_only'])) { $w .= ' AND i.deadline >= ?'; $p[] = today(); }
        if (!empty($f['q'])) {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $w .= ' AND (i.title LIKE ? OR c.name LIKE ? OR i.category LIKE ? OR i.description LIKE ?)';
            array_push($p, $like, $like, $like, $like);
        }
        if (!empty($f['category'])) { $w .= ' AND i.category = ?'; $p[] = $f['category']; }
        if (!empty($f['location'])) { $w .= ' AND i.location LIKE ?'; $p[] = '%' . addcslashes($f['location'], '%_\\') . '%'; }
        if (!empty($f['work_type'])) { $w .= ' AND i.work_type = ?'; $p[] = $f['work_type']; }
        if (!empty($f['duration'])) { $w .= ' AND i.duration_months = ?'; $p[] = (int)$f['duration']; }
        if (!empty($f['company_id'])) { $w .= ' AND i.company_id = ?'; $p[] = (int)$f['company_id']; }
        return $w;
    }

    public static function count(array $f): int
    {
        $p = [];
        $w = self::where($f, $p);
        return (int)DB::value('SELECT COUNT(*) FROM internships i JOIN companies c ON c.id = i.company_id' . $w, $p);
    }

    public static function search(array $f, int $limit, int $offset, string $sort = 'terbaru'): array
    {
        $p = [];
        $w = self::where($f, $p);
        $order = match ($sort) {
            'deadline' => 'i.deadline ASC, i.id DESC',
            'judul' => 'i.title ASC',
            default => 'i.id DESC',
        };
        return DB::all(self::SELECT . $w . ' ORDER BY ' . $order . ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset, $p);
    }

    public static function locations(): array
    {
        return array_column(DB::all("SELECT DISTINCT location FROM internships WHERE status = 'active' ORDER BY location"), 'location');
    }

    public static function durations(): array
    {
        return array_map('intval', array_column(DB::all("SELECT DISTINCT duration_months FROM internships WHERE status = 'active' ORDER BY duration_months"), 'duration_months'));
    }

    public static function recommended(int $userId, ?string $major, int $limit = 4): array
    {
        $p = [today(), $userId];
        $sql = self::SELECT . " WHERE i.status = 'active' AND i.deadline >= ? AND i.id NOT IN (SELECT internship_id FROM applications WHERE user_id = ?)";
        if ($major) {
            // Utamakan kategori/judul yang cocok dengan jurusan, lalu sisanya yang paling baru
            $like = '%' . addcslashes(mb_substr($major, 0, 40), '%_\\') . '%';
            $sql .= ' ORDER BY CASE WHEN i.title LIKE ? OR i.category LIKE ? OR i.description LIKE ? THEN 0 ELSE 1 END, i.id DESC';
            array_push($p, $like, $like, $like);
        } else {
            $sql .= ' ORDER BY i.id DESC';
        }
        return DB::all($sql . ' LIMIT ' . (int)$limit, $p);
    }

    public static function related(array $i, int $limit = 3): array
    {
        return DB::all(self::SELECT . " WHERE i.status = 'active' AND i.deadline >= ? AND i.id <> ? AND (i.category = ? OR i.company_id = ?) ORDER BY i.id DESC LIMIT " . (int)$limit, [today(), $i['id'], $i['category'], $i['company_id']]);
    }

    public static function save(?int $id, array $d): int
    {
        $d['updated_at'] = now();
        if ($id) { DB::update('internships', $d, 'id = ?', [$id]); return $id; }
        $d['created_at'] = now();
        return DB::insert('internships', $d);
    }

    public static function applicantCount(int $id): int
    {
        return (int)DB::value('SELECT COUNT(*) FROM applications WHERE internship_id = ?', [$id]);
    }

    public static function setStatus(int $id, string $status): void
    {
        DB::update('internships', ['status' => $status, 'updated_at' => now()], 'id = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        DB::exec('DELETE FROM internships WHERE id = ?', [$id]);
    }

    public static function isOpen(array $i): bool
    {
        return $i['status'] === 'active' && $i['deadline'] >= today();
    }
}
