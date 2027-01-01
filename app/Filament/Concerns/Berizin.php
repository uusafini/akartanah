<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Hak akses resource dari izin di database (lihat App\Support\Izin).
 * Resource mengisi static $izin, mis. 'produk' → produk.lihat, produk.ubah.
 */
trait Berizin
{
    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->can(static::$izin.'.lihat');
    }

    public static function canCreate(): bool
    {
        return static::bolehUbah();
    }

    public static function canEdit(Model $record): bool
    {
        return static::bolehUbah();
    }

    public static function canDelete(Model $record): bool
    {
        return static::bolehHapus();
    }

    public static function canDeleteAny(): bool
    {
        return static::bolehHapus();
    }

    public static function canForceDelete(Model $record): bool
    {
        return (bool) auth()->user()?->hasRole('Superadmin');
    }

    public static function canRestore(Model $record): bool
    {
        return static::bolehHapus();
    }

    protected static function bolehUbah(): bool
    {
        $u = auth()->user();

        return (bool) ($u?->can(static::$izin.'.ubah') || $u?->can(static::$izin.'.tulis'));
    }

    protected static function bolehHapus(): bool
    {
        $u = auth()->user();

        return (bool) ($u?->can(static::$izin.'.ubah') || $u?->can(static::$izin.'.terbit'));
    }

    public static function bolehTerbit(): bool
    {
        $u = auth()->user();

        return (bool) ($u?->can(static::$izin.'.terbit') || $u?->can(static::$izin.'.ubah'));
    }
}
