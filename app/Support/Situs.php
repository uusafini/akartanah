<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/** Bantuan kecil untuk tampilan situs publik. */
class Situs
{
    /** Pengaturan identitas situs (nama, alamat, WhatsApp, domain, footer). */
    public static function cfg(?string $kunci = null, mixed $bawaan = null): mixed
    {
        $cfg = Cache::remember('situs:cfg', 300, fn () => (array) (Setting::ambil('situs') ?? []));

        return $kunci ? ($cfg[$kunci] ?? $bawaan) : $cfg;
    }

    /** Mesin pencari boleh mengindeks hanya di produksi dan bila dinyalakan di Pengaturan Situs (bawaan: mati). */
    public static function bolehDiindeks(): bool
    {
        return app()->environment('production') && (bool) self::cfg('boleh_indeks', false);
    }

    public static function rupiah(int|float|null $n): string
    {
        return 'Rp '.number_format((int) $n, 0, ',', '.');
    }

    /** Pecahan harga untuk tampilan "Rp 14.900" bergaya prototipe: ['14', '900']. */
    public static function pecahHarga(int|float|null $n): array
    {
        $teks = number_format((int) $n, 0, ',', '.');
        $pos = strrpos($teks, '.');

        return $pos === false ? [$teks, ''] : [substr($teks, 0, $pos), substr($teks, $pos + 1)];
    }

    /** Tautan WhatsApp ke nomor AkarTanah dengan pesan siap kirim. */
    public static function wa(string $pesan = ''): string
    {
        $nomor = preg_replace('/\D/', '', (string) self::cfg('whatsapp', ''));

        return 'https://wa.me/'.$nomor.($pesan !== '' ? '?text='.rawurlencode($pesan) : '');
    }

    /** URL gambar dari disk publik (media/...) atau aset situs (img/situs/...). */
    public static function gambar(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        // Ikuti alamat yang sedang dibuka (dengan atau tanpa www), bukan APP_URL.
        return asset('storage/'.ltrim($path, '/'));
    }

    public static function aset(string $file): string
    {
        return asset('img/situs/'.$file);
    }
}
