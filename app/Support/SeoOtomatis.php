<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Isi otomatis SEO & terbit untuk konten (artikel, kabar, halaman): alamat, judul SEO, deskripsi SEO, kata kunci.
 * Nilai otomatis hanya mengisi kolom yang kosong atau yang belum diubah sendiri; semuanya tetap bisa diedit.
 */
class SeoOtomatis
{
    public const PANJANG_JUDUL = 60;

    public const PANJANG_DESKRIPSI = 155;

    /** Kata umum yang tidak dipakai sebagai kata kunci. */
    private const KATA_UMUM = ['dan', 'di', 'ke', 'dari', 'untuk', 'yang', 'dengan', 'agar', 'atau', 'ini', 'itu', 'cara', 'tips', 'panduan', 'bagaimana',
        'apa', 'kenapa', 'mengapa', 'para', 'pada', 'dalam', 'serta', 'juga', 'bisa', 'lebih', 'jadi', 'tanpa', 'saat', 'kami', 'kamu', 'anda', 'akartanah', 'vs'];

    public static function alamat(?string $judul): string
    {
        return Str::limit(Str::slug((string) $judul), 80, '');
    }

    /** Potong rapi di batas kata, tanpa memotong di tengah kata. */
    public static function potong(?string $teks, int $maks): string
    {
        $teks = trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode((string) $teks))));
        if (mb_strlen($teks) <= $maks) {
            return $teks;
        }
        $potong = mb_substr($teks, 0, $maks - 1);
        $spasi = mb_strrpos($potong, ' ');

        return rtrim($spasi > $maks * 0.6 ? mb_substr($potong, 0, $spasi) : $potong, " ,.;:–-").'…';
    }

    public static function judul(?string $judul): string
    {
        return static::potong($judul, static::PANJANG_JUDUL);
    }

    /** Deskripsi dari sumber pertama yang berisi (mis. ringkasan, paragraf pembuka, isi). */
    public static function deskripsi(mixed ...$sumber): string
    {
        foreach ($sumber as $s) {
            $s = is_array($s) ? implode(' ', array_map(fn ($x) => is_array($x) ? implode(' ', array_filter($x, 'is_string')) : (string) $x, $s)) : (string) $s;
            if (trim(strip_tags($s)) !== '') {
                return static::potong($s, static::PANJANG_DESKRIPSI);
            }
        }

        return '';
    }

    /** Kata kunci utama: 2–3 kata bermakna pertama dari judul. */
    public static function kataKunci(?string $judul): string
    {
        $kata = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower((string) $judul), -1, PREG_SPLIT_NO_EMPTY);
        $kata = array_values(array_filter($kata, fn ($k) => mb_strlen($k) > 2 && ! in_array($k, self::KATA_UMUM, true)));

        return implode(' ', array_slice($kata, 0, 3));
    }
}
