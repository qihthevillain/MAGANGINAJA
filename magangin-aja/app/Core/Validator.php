<?php
namespace App\Core;

/** Validasi input sederhana. Contoh: $v = new Validator($_POST); $v->required('name','Nama')->email('email'); */
class Validator
{
    public array $errors = [];

    public function __construct(private array $data) {}

    private function val(string $k): string
    {
        $v = $this->data[$k] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    private function fail(string $k, string $msg): self
    {
        $this->errors[$k] ??= $msg;
        return $this;
    }

    public function required(string $k, string $label): self
    {
        return $this->val($k) === '' ? $this->fail($k, "$label wajib diisi.") : $this;
    }

    public function min(string $k, string $label, int $n): self
    {
        $v = $this->val($k);
        return ($v !== '' && mb_strlen($v) < $n) ? $this->fail($k, "$label minimal $n karakter.") : $this;
    }

    public function max(string $k, string $label, int $n): self
    {
        return mb_strlen($this->val($k)) > $n ? $this->fail($k, "$label maksimal $n karakter.") : $this;
    }

    public function email(string $k, string $label = 'Email'): self
    {
        $v = $this->val($k);
        return ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) ? $this->fail($k, "Format $label tidak valid.") : $this;
    }

    public function password(string $k, string $label = 'Password'): self
    {
        $v = $this->data[$k] ?? '';
        if (!is_string($v) || $v === '') return $this;
        if (strlen($v) < 8) return $this->fail($k, "$label minimal 8 karakter.");
        if (!preg_match('/[A-Za-z]/', $v) || !preg_match('/\d/', $v)) return $this->fail($k, "$label harus mengandung huruf dan angka.");
        return $this;
    }

    public function matches(string $k, string $other, string $msg): self
    {
        return (($this->data[$k] ?? '') !== ($this->data[$other] ?? '')) ? $this->fail($k, $msg) : $this;
    }

    public function in(string $k, string $label, array $allowed): self
    {
        $v = $this->val($k);
        return ($v !== '' && !in_array($v, $allowed, true)) ? $this->fail($k, "$label tidak valid.") : $this;
    }

    public function intRange(string $k, string $label, int $min, int $max): self
    {
        $v = $this->val($k);
        if ($v === '') return $this;
        if (!ctype_digit($v) || (int)$v < $min || (int)$v > $max) return $this->fail($k, "$label harus berupa angka {$min} sampai {$max}.");
        return $this;
    }

    public function date(string $k, string $label): self
    {
        $v = $this->val($k);
        if ($v === '') return $this;
        $d = \DateTime::createFromFormat('Y-m-d', $v);
        return (!$d || $d->format('Y-m-d') !== $v) ? $this->fail($k, "$label tidak valid.") : $this;
    }

    public function phone(string $k, string $label = 'Nomor telepon'): self
    {
        $v = $this->val($k);
        return ($v !== '' && !preg_match('/^[0-9+\-\s()]{8,20}$/', $v)) ? $this->fail($k, "$label tidak valid.") : $this;
    }

    public function url(string $k, string $label = 'URL'): self
    {
        $v = $this->val($k);
        return ($v !== '' && !preg_match('#^https?://#i', $v) || ($v !== '' && !filter_var($v, FILTER_VALIDATE_URL))) ? $this->fail($k, "$label harus diawali http:// atau https://.") : $this;
    }

    public function custom(string $k, bool $ok, string $msg): self
    {
        return $ok ? $this : $this->fail($k, $msg);
    }

    public function ok(): bool
    {
        return !$this->errors;
    }
}
