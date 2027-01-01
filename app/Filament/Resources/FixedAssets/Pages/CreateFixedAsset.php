<?php

namespace App\Filament\Resources\FixedAssets\Pages;

use App\Filament\Resources\FixedAssets\FixedAssetResource;
use App\Support\Pembukuan;
use Filament\Resources\Pages\CreateRecord;

class CreateFixedAsset extends CreateRecord
{
    protected static string $resource = FixedAssetResource::class;

    protected function afterCreate(): void
    {
        // aset sebelum tanggal mulai masuk ke saldo awal
        if ($this->record->funding === 'Saldo awal' && ! empty(Pembukuan::cfg()['saldo_awal'])) {
            Pembukuan::aman(fn () => Pembukuan::simpanSaldoAwal((array) Pembukuan::cfg()['saldo_awal']));
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
