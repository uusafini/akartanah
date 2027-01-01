<?php

namespace App\Filament\Resources\StockCounts\Pages;

use App\Filament\Resources\StockCounts\StockCountResource;
use App\Models\Item;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditStockCount extends EditRecord
{
    protected static string $resource = StockCountResource::class;

    protected function getHeaderActions(): array
    {
        $draf = fn () => $this->record->status === 'Draf';

        return [
            Action::make('isi')->label('Tambah semua barang')->icon(Heroicon::OutlinedListBullet)->color('gray')
                ->visible($draf)
                ->schema([Select::make('jenis')->label('Jenis barang')->options(['' => 'Semua jenis'] + Item::JENIS)->default('')->native(false)])
                ->action(function (array $data) {
                    $ada = $this->record->items()->pluck('item_id');
                    $urut = (int) $this->record->items()->max('sort');
                    $baru = Item::query()->aktif()->whereNotIn('id', $ada)->when($data['jenis'] ?? null, fn ($q, $j) => $q->where('type', $j))
                        ->orderBy('code')->get();
                    foreach ($baru as $i) {
                        $this->record->items()->create(['item_id' => $i->id, 'sort' => ++$urut]);
                    }
                    $this->fillForm();
                    Notification::make()->success()->title($baru->count().' barang ditambahkan ke daftar hitung')->send();
                }),
            Action::make('setujui')->label('Setujui & bukukan')->icon(Heroicon::OutlinedCheckBadge)->color('success')
                ->visible(fn () => $draf() && StockCountResource::bolehSetujui())
                ->requiresConfirmation()
                ->modalDescription('Selisih antara stok fisik dan stok sistem dibukukan sebagai mutasi Opname. Setelah disetujui, opname tidak bisa diubah.')
                ->action(function () {
                    $this->save(false);
                    $n = $this->record->setujui();
                    $this->fillForm();
                    Notification::make()->success()->title("Opname disetujui: {$n} barang berubah stoknya")->send();
                }),
            Action::make('batal')->label('Batalkan')->color('gray')->visible($draf)->requiresConfirmation()
                ->action(function () {
                    $this->record->forceFill(['status' => 'Batal'])->save();
                    $this->fillForm();
                }),
            DeleteAction::make()->visible($draf),
        ];
    }

    protected function getFormActions(): array
    {
        return $this->record->terkunci() ? [] : parent::getFormActions();
    }
}
