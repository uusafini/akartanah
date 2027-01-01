<?php

namespace App\Filament\Resources\NurseryBatches\Pages;

use App\Filament\Resources\NurseryBatches\NurseryBatchResource;
use App\Models\NurseryBatch;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateNurseryBatch extends CreateRecord
{
    protected static string $resource = NurseryBatchResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $ambil = (bool) ($this->data['ambil_bahan'] ?? false);
        try {
            return DB::transaction(function () use ($data, $ambil) {
                $b = NurseryBatch::query()->create($data);
                $bahan = $ambil ? $b->protocol->components()->with('item')->where('stage', 'Semai')->get()
                    ->map(fn ($k) => ['item_id' => $k->item_id, 'qty' => $k->kebutuhan((int) $b->sown_qty)])->all() : [];
                $b->catatKegiatan(['done_on' => $b->sown_on->toDateString(), 'activity' => 'Semai / tanam', 'labor_people' => 0, 'bahan' => $bahan,
                    'notes' => 'Tanam '.$b->sown_qty.' benih/stek.']);

                return $b;
            });
        } catch (\RuntimeException $e) {
            Notification::make()->title('Batch belum dibuat')->body($e->getMessage().' Matikan "Catat bahan semai dari stok" bila bahannya belum dicatat di stok.')->danger()->persistent()->send();
            $this->halt();
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
