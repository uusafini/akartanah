<?php

namespace App\Filament\Support;

use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/** Tab cepat per status di atas tabel, dengan jumlah di tiap tab. */
class TabStatus
{
    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @param  array<string, string|array>  $daftar  label => status (atau daftar status)
     */
    public static function buat(string $model, array $daftar, string $kolom = 'status', array $tambahan = []): array
    {
        $jumlah = $model::query()->selectRaw("$kolom as s, count(*) as n")->groupBy($kolom)->pluck('n', 's');
        $tabs = ['semua' => Tab::make('Semua')->badge($jumlah->sum() ?: null)];
        foreach ($daftar as $label => $status) {
            $status = (array) $status;
            $n = collect($status)->sum(fn ($s) => (int) ($jumlah[$s] ?? 0));
            $tabs[\Illuminate\Support\Str::slug($label)] = Tab::make($label)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn($kolom, $status))
                ->badge($n ?: null)
                ->badgeColor(Warna::status($status[0]));
        }

        return $tabs + $tambahan;
    }
}
