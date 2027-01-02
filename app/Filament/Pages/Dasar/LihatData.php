<?php

namespace App\Filament\Pages\Dasar;

use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Halaman lihat data (hanya baca) dengan tombol "Ubah". Isinya memakai formulir resource dalam mode lihat,
 * ditata seperti teks biasa lewat kelas .at-lihat-data di akartanah.css.
 */
abstract class LihatData extends ViewRecord
{
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'at-lihat-data'];
    }

    /** Judul halaman cukup nama datanya (kata "Lihat" sudah ada di jejak navigasi). */
    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        return $this->getRecordTitle();
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Ubah')->icon(Heroicon::OutlinedPencilSquare)->button(),
        ];
    }
}
