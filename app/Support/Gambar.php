<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Gambar kecil (thumbnail) untuk tabel dan kartu dashboard/website.
 * Dibuat sekali saat pertama diminta, disimpan di storage/app/public/kecil/<lebar>/… sebagai WebP.
 * SVG, GIF, dan file yang gagal diproses memakai gambar aslinya.
 */
class Gambar
{
    public static function kecil(?string $path, int $lebar = 320): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http')) {
            return $path;
        }
        $path = ltrim($path, '/');
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || ! function_exists('imagewebp')) {
            return Situs::gambar($path);
        }
        $disk = Storage::disk('public');
        $tujuan = 'kecil/'.$lebar.'/'.preg_replace('/\.[a-z0-9]+$/i', '', $path).'.webp';
        if (! $disk->exists($tujuan) && ! self::buat($disk->path($path), $disk->path($tujuan), $lebar)) {
            return Situs::gambar($path);
        }

        return Situs::gambar($tujuan);
    }

    private static function buat(string $asal, string $tujuan, int $lebar): bool
    {
        try {
            if (! is_file($asal) || filesize($asal) > 15 * 1024 * 1024) {
                return false;
            }
            [$w, $h, $tipe] = @getimagesize($asal) ?: [0, 0, 0];
            if ($w < 1 || $h < 1) {
                return false;
            }
            $src = match ($tipe) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($asal),
                IMAGETYPE_PNG => @imagecreatefrompng($asal),
                IMAGETYPE_WEBP => @imagecreatefromwebp($asal),
                default => false,
            };
            if (! $src) {
                return false;
            }
            $baruW = min($lebar, $w);
            $baruH = (int) max(1, round($h * $baruW / $w));
            $dst = imagecreatetruecolor($baruW, $baruH);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $baruW, $baruH, $w, $h);
            @mkdir(dirname($tujuan), 0775, true);
            $ok = imagewebp($dst, $tujuan, 78);
            imagedestroy($src);
            imagedestroy($dst);

            return $ok;
        } catch (Throwable) {
            return false;
        }
    }
}
