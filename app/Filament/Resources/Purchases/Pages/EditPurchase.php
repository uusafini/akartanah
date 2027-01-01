<?php

namespace App\Filament\Resources\Purchases\Pages;

use App\Filament\Resources\Purchases\PurchaseResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPurchase extends EditRecord
{
    protected static string $resource = PurchaseResource::class;

    protected function afterSave(): void
    {
        if ($this->record->bisaDiubah()) {
            $this->record->hitungUlang();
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
            PurchaseResource::aksiTerima()->after(fn () => $this->segarkan()),
            PurchaseResource::aksiBayar()->after(fn () => $this->segarkan()),
            Action::make('batal')->label('Batalkan nota')->color('gray')->requiresConfirmation()
                ->visible(fn () => PurchaseResource::canEdit($this->record) && $this->record->bisaDiubah() && ! $this->record->payments()->exists())
                ->modalDescription('Nota dibatalkan dan tidak bisa diterima atau dibayar. Nota tetap tersimpan untuk riwayat.')
                ->action(function () {
                    $this->record->forceFill(['is_cancelled' => true])->save();
                    $this->segarkan();
                    Notification::make()->success()->title('Nota dibatalkan')->send();
                }),
            DeleteAction::make()->visible(fn () => PurchaseResource::canDelete($this->record)),
        ];
    }
}
