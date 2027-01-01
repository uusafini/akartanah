<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Ringkasan';

    protected static ?string $title = 'Ringkasan dashboard';

    public function getSubheading(): ?string
    {
        return now()->locale('id')->translatedFormat('l, j F Y');
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
