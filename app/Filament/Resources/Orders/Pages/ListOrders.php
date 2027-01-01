<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return \App\Filament\Support\TabStatus::buat(\App\Models\Order::class, ['Perlu dikonfirmasi' => 'Menunggu konfirmasi', 'Menunggu bayar' => 'Menunggu bayar', 'Perlu dikirim' => ['Dibayar', 'Dikemas'], 'Dikirim' => 'Dikirim', 'Selesai' => 'Selesai', 'Dibatalkan' => 'Dibatalkan']);
    }
}
