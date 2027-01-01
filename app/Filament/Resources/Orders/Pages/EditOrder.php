<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Exceptions\StokKurang;
use App\Support\PenjualanStok;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\DB;

use App\Filament\Resources\Orders\OrderResource;
use App\Support\Keranjang;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    /** Stok mengikuti status pesanan (cadang saat dikonfirmasi, keluar saat dikirim). Gagal = simpan dibatalkan. */
    protected function afterSave(): void
    {
        try {
            PenjualanStok::sinkron($this->record->refresh());
        } catch (StokKurang $e) {
            Notification::make()->danger()->title('Pesanan belum disimpan')->body($e->getMessage().' Isi stok lewat pembelian, produksi, atau opname dulu.')->persistent()->send();
            throw (new Halt())->rollBackDatabaseTransaction();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kirimRincian')
                ->label('Kirim rincian ke WhatsApp')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('success')
                ->tooltip('Isi ongkir lalu tekan Simpan dulu, agar total yang terkirim sudah benar.')
                ->visible(fn () => filled($this->record->recipient_phone))
                ->url(fn () => 'https://wa.me/'.preg_replace('/\\D/', '', (string) $this->record->recipient_phone).'?text='.rawurlencode(Keranjang::pesanRincian($this->record->fresh('items'))))
                ->openUrlInNewTab(),
            Action::make('tandaiBayar')
                ->label('Tandai menunggu bayar')
                ->color('warning')
                ->visible(fn () => $this->record->status === 'Menunggu konfirmasi')
                ->requiresConfirmation()
                ->modalDescription('Pastikan ongkir sudah diisi dan rincian sudah dikirim ke pelanggan.')
                ->action(function (Action $action) {
                    try {
                        DB::transaction(function () {
                            $this->record->update(['status' => 'Menunggu bayar']);
                            PenjualanStok::sinkron($this->record->refresh());
                        });
                    } catch (StokKurang $e) {
                        $this->record->refresh();
                        Notification::make()->danger()->title('Status belum diubah')->body($e->getMessage())->persistent()->send();
                        $action->halt();
                    }
                    $this->refreshFormData(['status']);
                    Notification::make()->title('Status diubah ke Menunggu bayar')->success()->send();
                }),
            Action::make('lihatStatus')
                ->label('Halaman status')
                ->color('gray')
                ->visible(fn () => filled($this->record->access_token))
                ->url(fn () => $this->record->urlStatus())
                ->openUrlInNewTab(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /** Total selalu dihitung ulang agar tidak salah ketik. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['items']) && is_array($data['items'])) {
            $data['subtotal'] = collect($data['items'])->sum(fn ($i) => (int) ($i['total'] ?? ((int) ($i['price'] ?? 0) * (int) ($i['qty'] ?? 0))));
        }
        $data['total'] = max(0, (int) ($data['subtotal'] ?? 0) + (int) ($data['shipping'] ?? 0) - (int) ($data['discount'] ?? 0));

        return $data;
    }
}
