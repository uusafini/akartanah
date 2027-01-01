<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Resources\Articles\ArticleResource;
use Filament\Actions\CreateAction;
use App\Filament\Concerns\PunyaTampilanKartu;
use Filament\Resources\Pages\ListRecords;

class ListArticles extends ListRecords
{
    use PunyaTampilanKartu;

    protected static string $tampilanBawaan = 'kartu';

    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return \App\Filament\Support\TabStatus::buat(\App\Models\Article::class, ['Terbit' => 'Terbit', 'Perlu ditinjau' => 'Perlu ditinjau', 'Draf' => 'Draf', 'Diarsipkan' => 'Diarsipkan']);
    }
}
