<?php
namespace App\Core;

/** Upload file aman: cek ukuran, tipe asli (bukan hanya ekstensi), nama acak. */
class Upload
{
    /** @return array{0:?array,1:?string} [[stored,original], error] ; [null,null] jika tidak ada file dan opsional */
    public static function pdf(string $field, bool $required, string $label): array
    {
        $f = $_FILES[$field] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $required ? [null, "$label wajib diunggah."] : [null, null];
        }
        if (is_array($f['error']) || $f['error'] !== UPLOAD_ERR_OK) {
            $big = in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
            return [null, $big ? "$label terlalu besar (maks. " . format_bytes(config('uploads.max_pdf_bytes')) . ')' : "$label gagal diunggah, coba lagi."];
        }
        if ($f['size'] > config('uploads.max_pdf_bytes')) return [null, "$label terlalu besar (maks. " . format_bytes(config('uploads.max_pdf_bytes')) . ').'];
        if ($f['size'] < 100 || !is_uploaded_file($f['tmp_name']) && !self::isTestRun()) return [null, "$label tidak valid."];

        $head = (string)file_get_contents($f['tmp_name'], false, null, 0, 1024);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if ($mime !== 'application/pdf' || strpos($head, '%PDF') !== 0) return [null, "$label harus berupa file PDF."];

        $name = bin2hex(random_bytes(16)) . '.pdf';
        $dest = STORAGE_DIR . '/documents/' . $name;
        $ok = is_uploaded_file($f['tmp_name']) ? move_uploaded_file($f['tmp_name'], $dest) : copy($f['tmp_name'], $dest);
        if (!$ok) return [null, "$label gagal disimpan di server."];
        return [[$name, self::cleanName($f['name'])], null];
    }

    /** @return array{0:?string,1:?string} [namaFile, error] */
    public static function image(string $field, string $subdir, string $label): array
    {
        $f = $_FILES[$field] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
        if (is_array($f['error']) || $f['error'] !== UPLOAD_ERR_OK) return [null, "$label gagal diunggah."];
        if ($f['size'] > config('uploads.max_image_bytes')) return [null, "$label terlalu besar (maks. " . format_bytes(config('uploads.max_image_bytes')) . ').'];
        $info = @getimagesize($f['tmp_name']);
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if (!$info || !isset($types[$info[2]])) return [null, "$label harus berupa gambar JPG, PNG, atau WEBP."];
        $name = bin2hex(random_bytes(12)) . '.' . $types[$info[2]];
        $dest = ROOT_DIR . '/assets/uploads/' . $subdir . '/' . $name;
        $ok = is_uploaded_file($f['tmp_name']) ? move_uploaded_file($f['tmp_name'], $dest) : copy($f['tmp_name'], $dest);
        return $ok ? [$name, null] : [null, "$label gagal disimpan di server."];
    }

    public static function deleteDocument(?string $name): void
    {
        if ($name && preg_match('/^[a-f0-9]{32}\.pdf$/', $name)) @unlink(STORAGE_DIR . '/documents/' . $name);
    }

    public static function deleteImage(?string $name, string $subdir): void
    {
        if ($name && preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $name)) @unlink(ROOT_DIR . '/assets/uploads/' . $subdir . '/' . $name);
    }

    private static function cleanName(string $n): string
    {
        $n = preg_replace('/[^\p{L}\p{N}\s._()-]/u', '', basename($n));
        return mb_substr($n !== '' ? $n : 'dokumen.pdf', 0, 120);
    }

    private static function isTestRun(): bool
    {
        return getenv('MAGANGIN_TEST') === '1';
    }
}
