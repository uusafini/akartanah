<?php

namespace App\Filament\Resources\FixedAssets\Pages;

use App\Filament\Resources\FixedAssets\FixedAssetResource;
use App\Support\Pembukuan;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFixedAsset extends EditRecord
{
    protected static string $resource = FixedAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->visible(fn () => FixedAssetResource::canDelete($this->record))
            ->after(fn () => Pembukuan::aman(fn () => ! empty(Pembukuan::cfg()['saldo_awal']) ? Pembukuan::simpanSaldoAwal((array) Pembukuan::cfg()['saldo_awal']) : null))];
    }

    protected function afterSave(): void
    {
        if ($this->record->funding === 'Saldo awal' && ! empty(Pembukuan::cfg()['saldo_awal'])) {
            Pembukuan::aman(fn () => Pembukuan::simpanSaldoAwal((array) Pembukuan::cfg()['saldo_awal']));
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
