<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PesananTerbaruWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Pesanan terbaru';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('pesanan.lihat');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->with('customer')->latest())
            ->defaultPaginationPageOption(5)
            ->paginated([5])
            ->columns([
                TextColumn::make('number')->label('No. pesanan')->weight('bold'),
                TextColumn::make('customer.name')->label('Pelanggan')->placeholder('—'),
                TextColumn::make('channel')->label('Kanal')->formatStateUsing(fn ($state) => Order::KANAL[$state] ?? $state),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn ($state) => 'Rp '.number_format((int) $state, 0, ',', '.')),
                TextColumn::make('status')->label('Status')->badge()->color(fn ($state) => match ($state) {
                    'Selesai' => 'success', 'Dibatalkan' => 'danger', 'Menunggu bayar' => 'warning', default => 'gray',
                }),
                TextColumn::make('created_at')->label('Tanggal')->date('j M Y'),
            ])
            ->recordUrl(fn (Order $r) => OrderResource::getUrl('edit', ['record' => $r]))
            ->emptyStateHeading('Belum ada pesanan')
            ->emptyStateDescription('Pesanan dari website, chat, dan toko akan muncul di sini.');
    }
}
