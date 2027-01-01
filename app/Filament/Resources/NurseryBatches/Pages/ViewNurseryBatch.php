<?php

namespace App\Filament\Resources\NurseryBatches\Pages;

use App\Filament\Resources\NurseryBatches\NurseryBatchResource;
use App\Support\Stok;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewNurseryBatch extends ViewRecord
{
    protected static string $resource = NurseryBatchResource::class;

    public function getTitle(): string
    {
        return $this->record->code;
    }

    public function getSubheading(): ?string
    {
        return $this->record->protocol?->nama_lengkap.' · '.$this->record->protocol?->method;
    }

    protected function getHeaderActions(): array
    {
        return [
            NurseryBatchResource::aksiCatat(),
            NurseryBatchResource::aksiPanen(),
            ActionGroup::make([
                EditAction::make()->label('Ubah data batch'),
                NurseryBatchResource::aksiTutup(),
            ])->label('Lainnya')->button()->color('gray'),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        // Dihitung ulang setiap render agar angka langsung berubah setelah catat kegiatan / panen.
        return $schema->components([
            View::make('filament.pembibitan.batch')->viewData(function () {
                $b = $this->record->fresh(['protocol.components.item', 'warehouse', 'supplier', 'pic', 'outputItem', 'logs.items.item', 'logs.user', 'harvests.item', 'harvests.warehouse']);
                $this->record->setRawAttributes($b->getAttributes(), true);

                return [
                    'b' => $b,
                    'pop' => $b->populasi(),
                    'biaya' => Stok::bolehLihatHarga() ? $b->rincianBiaya() : null,
                    'jadwal' => $b->jadwal(14),
                    'bolehUbah' => (bool) auth()->user()?->can('pembibitan.ubah'),
                ];
            })->columnSpanFull(),
        ]);
    }
}
