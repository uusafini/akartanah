<?php

namespace App\Filament\Resources\Productions\Pages;

use App\Filament\Resources\Productions\ProductionResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProduction extends EditRecord
{
    protected static string $resource = ProductionResource::class;

    protected function afterSave(): void
    {
        if ($this->record->bisaDiubah()) {
            $this->record->susunKebutuhan();
        }
        $this->segarkan();
    }

    private function segarkan(): void
    {
        $this->record->refresh();
        $this->fillForm();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lembarKerja')->label('Cetak lembar kerja')->icon(\Filament\Support\Icons\Heroicon::OutlinedPrinter)->color('gray')
                ->url(fn () => route('admin.produksi.lembar-kerja', $this->record), shouldOpenInNewTab: true),
            ProductionResource::aksiMulai()->after(fn () => $this->segarkan()),
            ProductionResource::aksiSelesai()->after(fn () => $this->segarkan()),
            ProductionResource::aksiKemas()->after(fn () => $this->segarkan()),
            Action::make('batal')->label('Batalkan')->color('gray')->requiresConfirmation()
                ->visible(fn () => ProductionResource::canEdit($this->record) && in_array($this->record->status, ['Rencana', 'Berjalan'], true))
                ->modalDescription('Stok belum bergerak sampai produksi selesai, jadi membatalkan tidak mengubah stok. Batch yang belum diuji ikut dihapus.')
                ->action(function () {
                    $this->record->batalkan();
                    $this->segarkan();
                    Notification::make()->success()->title('Produksi dibatalkan')->send();
                }),
            DeleteAction::make()->visible(fn () => ProductionResource::canDelete($this->record)),
        ];
    }

    protected function getFormActions(): array
    {
        return $this->record->bisaDiubah() ? parent::getFormActions() : [];
    }
}
