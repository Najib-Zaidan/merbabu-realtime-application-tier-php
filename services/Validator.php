<?php
/** Pembersih input teks yang dipakai modul Master Data. */
class Validator
{
    /** Mengembalikan teks bersih (null jika kosong) dan mencatat kesalahan ke $err. */
    public static function teks(array $d, string $field, int $maks, bool $wajib, array &$err): ?string
    {
        $v = $d[$field] ?? '';
        if (!is_scalar($v)) {
            $err[$field] = 'Format tidak valid.';
            return null;
        }
        $v = trim((string) $v);
        if ($v === '') {
            if ($wajib) {
                $err[$field] = 'Wajib diisi.';
            }
            return null;
        }
        if (preg_match_all('/./us', $v) > $maks) {
            $err[$field] = "Maksimal $maks karakter.";
        }
        return $v;
    }

    public static function bulat(mixed $v, int $min): bool
    {
        return is_scalar($v) && !is_bool($v) && ctype_digit((string) $v) && (int) $v >= $min && (int) $v <= 1000000000;
    }

    public static function meta(int $halaman, int $perHalaman, int $total): array
    {
        return ['page' => $halaman, 'per_page' => $perHalaman, 'total' => $total,
                'total_pages' => (int) ceil($total / $perHalaman)];
    }
}
