<?php

namespace App\Filament\Resources\Journals\Pages;

use App\Filament\Resources\Journals\JournalResource;
use App\Support\Pembukuan;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateJournal extends CreateRecord
{
    protected static string $resource = JournalResource::class;

    protected static ?string $title = 'Jurnal manual';

    protected function handleRecordCreation(array $data): Model
    {
        $baris = collect($data['baris'] ?? [])->map(fn ($b) => [(int) $b['account_id'], (int) ($b['debit'] ?? 0), (int) ($b['credit'] ?? 0), $b['memo'] ?? null])->all();
        try {
            $j = Pembukuan::posting(null, $data['date'], 'Manual', $data['description'], $baris)
                ?? throw new \RuntimeException('Isi minimal satu baris dengan nilai.');
            $j->forceFill(['branch_id' => $data['branch_id'] ?? \App\Models\Branch::pusatId()])->save();

            return $j;
        } catch (\RuntimeException $e) {
            Notification::make()->title('Belum tersimpan')->body($e->getMessage())->danger()->send();
            $this->halt();
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
