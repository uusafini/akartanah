<?php

namespace App\Filament\Support;

/**
 * Pilihan tampilan Daftar/Kartu per pengguna dan per halaman, disimpan di users.preferences.
 * Bila belum pernah memilih: di HP (cookie at_layar=hp, diisi skrip kecil di dashboard) Kartu, selain itu bawaan halaman.
 */
class Tampilan
{
    public static function ambil(string $kunci, string $bawaan): string
    {
        $pilihan = data_get(auth()->user()?->preferences, 'tampilan.'.$kunci);
        if (in_array($pilihan, ['daftar', 'kartu'], true)) {
            return $pilihan;
        }

        return self::hp() ? 'kartu' : $bawaan;
    }

    public static function simpan(string $kunci, string $nilai): void
    {
        $u = auth()->user();
        if (! $u || ! in_array($nilai, ['daftar', 'kartu'], true)) {
            return;
        }
        $pref = (array) ($u->preferences ?? []);
        $pref['tampilan'][$kunci] = $nilai;
        $u->forceFill(['preferences' => $pref])->saveQuietly();
    }

    public static function hp(): bool
    {
        return request()->cookie('at_layar') === 'hp' || ($_COOKIE['at_layar'] ?? null) === 'hp';
    }
}
