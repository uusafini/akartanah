<?php

namespace App\Filament\Resources\NurseryBatches\Pages;

use App\Filament\Resources\NurseryBatches\NurseryBatchResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNurseryBatch extends EditRecord
{
    protected static string $resource = NurseryBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->visible(fn () => NurseryBatchResource::canDelete($this->record))];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
