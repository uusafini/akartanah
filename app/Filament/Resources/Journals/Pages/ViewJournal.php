<?php

namespace App\Filament\Resources\Journals\Pages;

use App\Filament\Resources\Journals\JournalResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewJournal extends ViewRecord
{
    protected static string $resource = JournalResource::class;

    public function getTitle(): string
    {
        return $this->record->number;
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->visible(fn () => JournalResource::canDelete($this->record))];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.keuangan.jurnal')->viewData(['j' => $this->record->load(['lines.account', 'user', 'source'])])->columnSpanFull(),
        ]);
    }
}
