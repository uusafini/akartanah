<?php

namespace App\Filament\Support;

use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/** Tab cepat per status di atas tabel, dengan jumlah di tiap tab. */
class TabStatus
{
    /** Ikon tiap tab status (label => ikon heroicon). Label yang tidak ada memakai ikon titik. */
    public const IKON = [
        'Semua' => 'heroicon-o-squares-2x2',
        'Perlu dikonfirmasi' => 'heroicon-o-bell-alert', 'Menunggu bayar' => 'heroicon-o-banknotes',
        'Perlu dikirim' => 'heroicon-o-archive-box', 'Dikirim' => 'heroicon-o-truck',
        'Selesai' => 'heroicon-o-check-circle', 'Dibatalkan' => 'heroicon-o-x-circle',
        'Terbit' => 'heroicon-o-globe-alt', 'Perlu ditinjau' => 'heroicon-o-eye', 'Draf' => 'heroicon-o-pencil-square',
        'Diarsipkan' => 'heroicon-o-archive-box-arrow-down',
        'Aktif' => 'heroicon-o-check-badge', 'Uji pasar' => 'heroicon-o-beaker', 'Nonaktif' => 'heroicon-o-pause-circle',
        'Berjalan' => 'heroicon-o-arrow-path', 'Gagal' => 'heroicon-o-exclamation-triangle',
    ];

    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @param  array<string, string|array>  $daftar  label => status (atau daftar status)
     */
    public static function buat(string $model, array $daftar, string $kolom = 'status', array $tambahan = []): array
    {
        $jumlah = $model::query()->selectRaw("$kolom as s, count(*) as n")->groupBy($kolom)->pluck('n', 's');
        $tabs = ['semua' => Tab::make('Semua')->icon(self::IKON['Semua'])->badge($jumlah->sum() ?: null)];
        foreach ($daftar as $label => $status) {
            $status = (array) $status;
            $n = collect($status)->sum(fn ($s) => (int) ($jumlah[$s] ?? 0));
            $tabs[\Illuminate\Support\Str::slug($label)] = Tab::make($label)
                ->icon(self::IKON[$label] ?? 'heroicon-o-stop-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn($kolom, $status))
                ->badge($n ?: null)
                ->badgeColor(Warna::status($status[0]));
        }

        return $tabs + $tambahan;
    }
}
