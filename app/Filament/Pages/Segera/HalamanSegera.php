<?php

namespace App\Filament\Pages\Segera;

use Filament\Pages\Page;

/**
 * Dasar halaman menu yang modulnya belum dibangun. Tampil di menu dengan lencana "Segera";
 * bila dibuka menampilkan keterangan "dalam pengembangan" dan rencana fiturnya.
 */
abstract class HalamanSegera extends Page
{
    protected string $view = 'filament.segera';

    /** Izin yang dibutuhkan untuk melihat menu ini, mis. 'pesanan.lihat'. */
    protected static string $izinLihat = 'pengguna.lihat';

    /** Satu kalimat: untuk apa menu ini. */
    protected static string $guna = '';

    /** Rencana isi modul. @var list<string> */
    protected static array $rencana = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can(static::$izinLihat);
    }

    public static function getNavigationBadge(): ?string
    {
        return 'Segera';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'gray';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Dalam pengembangan';
    }

    protected function getViewData(): array
    {
        return ['guna' => static::$guna, 'rencana' => static::$rencana, 'ikon' => static::$navigationIcon, 'grup' => static::$cluster ? static::$cluster::getNavigationLabel() : static::$navigationGroup];
    }
}
