<?php

namespace App\Filament\Resources\NurseryBatches\Pages;

use App\Filament\Resources\NurseryBatches\NurseryBatchResource;
use App\Filament\Support\TabStatus;
use App\Models\NurseryBatch;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNurseryBatches extends ListRecords
{
    protected static string $resource = NurseryBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Mulai batch baru')];
    }

    public function getTabs(): array
    {
        return TabStatus::buat(NurseryBatch::class, ['Berjalan' => 'Berjalan', 'Selesai' => 'Selesai', 'Gagal' => 'Gagal']);
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'berjalan';
    }
}
