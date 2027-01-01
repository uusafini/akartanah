<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Exceptions\StokKurang;
use App\Filament\Resources\Orders\OrderResource;
use App\Support\PenjualanStok;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function afterCreate(): void
    {
        try {
            PenjualanStok::sinkron($this->record->refresh());
        } catch (StokKurang $e) {
            Notification::make()->danger()->title('Pesanan belum dibuat')->body($e->getMessage())->persistent()->send();
            throw (new Halt())->rollBackDatabaseTransaction();
        }
    }
}
