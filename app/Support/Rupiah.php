<?php

namespace App\Support;

/**
 * Angka rupiah gaya Indonesia: titik pemisah ribuan, koma desimal (mis. "39.000", "1.250,5").
 * Dipakai komponen isian Rupiah agar harga mudah dibaca, tetapi yang disimpan tetap angka biasa.
 */
class Rupiah
{
    /** Ubah teks/angka menjadi angka; null bila kosong, false bila bukan angka. */
    public static function parse(mixed $v, bool $desimal = true): int|float|null|false
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_int($v) || is_float($v)) {
            return $desimal ? $v + 0 : (int) round($v);
        }
        if (! is_string($v)) {
            return false;
        }
        $s = str_replace(['Rp', 'rp', ' ', "\u{00A0}"], '', trim($v));
        if ($s === '') {
            return null;
        }
        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d*)?$/', $s)) {
            // format Indonesia dengan titik ribuan: 1.250.000 atau 1.250,5
            $s = str_replace(['.', ','], ['', '.'], $s);
        } elseif (preg_match('/^-?\d+,\d*$/', $s)) {
            // koma desimal tanpa titik ribuan: 1250,5
            $s = str_replace(',', '.', $s);
        } elseif (! preg_match('/^-?\d+(\.\d+)?$/', $s)) {
            // selain angka mesin (39000 / 39000.00) dianggap tidak sah
            return false;
        }
        $s = rtrim($s, '.');
        if (! is_numeric($s)) {
            return false;
        }
        $n = $s + 0;

        return $desimal ? $n : (int) round($n);
    }

    /** Angka untuk hitungan (0 bila kosong/tidak sah). */
    public static function angka(mixed $v): float
    {
        $n = self::parse($v);

        return $n === null || $n === false ? 0.0 : (float) $n;
    }

    /** Tulis angka dengan titik ribuan; desimal (maks 2 digit) memakai koma bila ada. */
    public static function format(mixed $v, bool $desimal = false): ?string
    {
        $n = self::parse($v);
        if ($n === null || $n === false) {
            return is_string($v) ? $v : null;
        }
        if (! $desimal || floor((float) $n) == (float) $n) {
            return number_format((float) $n, 0, ',', '.');
        }

        return rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    }
}
