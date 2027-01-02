<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** Peran sebelum disimpan, untuk mencatat perubahan peran di log aktivitas. */
    private array $peranLama = [];

    protected function beforeSave(): void
    {
        $this->peranLama = $this->record->roles()->pluck('name')->sort()->values()->all();
    }

    protected function afterSave(): void
    {
        $baru = $this->record->roles()->pluck('name')->sort()->values()->all();
        if ($baru !== $this->peranLama) {
            \App\Support\Aktivitas::aksi('Pengguna', 'Peran pengguna diubah: '.$this->record->name, $this->record,
                ['Peran lama' => implode(', ', $this->peranLama) ?: '-', 'Peran baru' => implode(', ', $baru) ?: '-']);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
