<?php

namespace App\Filament\Concerns;

use App\Filament\Support\Tampilan;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Untuk halaman daftar (ListRecords): tombol pengalih tampilan Daftar / Kartu.
 * Resource-nya wajib punya static kartu(Model $record): array (isi kartu, lihat resources/views/filament/tabel/kartu.blade.php).
 * Cari, filter, urutan, dan paginasi tetap sama di kedua tampilan.
 */
trait PunyaTampilanKartu
{
    public string $tampilan = 'daftar';

    /** Bawaan bila pengguna belum memilih: 'daftar' atau 'kartu'. Ditimpa di halaman dengan properti $tampilanBawaan. */
    protected function tampilanBawaan(): string
    {
        return property_exists($this, 'tampilanBawaan') ? static::$tampilanBawaan : 'daftar';
    }

    protected function kunciTampilan(): string
    {
        return class_basename(static::class);
    }

    public function mountPunyaTampilanKartu(): void
    {
        $this->tampilan = Tampilan::ambil($this->kunciTampilan(), $this->tampilanBawaan());
    }

    public function table(Table $table): Table
    {
        $table = parent::table($table);
        $resource = static::getResource();
        $kartu = $this->tampilan === 'kartu';

        // Tombol pengalih di baris yang sama dengan kotak Cari (kiri)
        $table->toolbarActions([
            \Filament\Actions\ActionGroup::make([
                $this->tombolTampilan('daftar', 'Daftar', Heroicon::OutlinedListBullet),
                $this->tombolTampilan('kartu', 'Kartu', Heroicon::OutlinedSquares2x2),
            ])->buttonGroup(),
            ...$table->getToolbarActions(),
        ]);

        if ($kartu) {
            $halaman = $this;
            $table->content(fn () => view('filament.tabel.kartu', [
                'kartu' => fn ($record) => $resource::kartu($record),
                'siapkan' => fn ($records) => method_exists($resource, 'siapkanKartu') ? $resource::siapkanKartu($records) : null,
                'url' => fn ($record) => $halaman->getTable()->getRecordUrl($record),
            ]))
                ->paginated([12, 24, 48])
                ->defaultPaginationPageOption(12);
        }

        return $table;
    }

    protected function tombolTampilan(string $nilai, string $label, $ikon): Action
    {
        $aktif = $this->tampilan === $nilai;

        return Action::make('tampilan_'.$nilai)
            ->label($label)->tooltip('Tampilan '.strtolower($label))
            ->icon($ikon)->iconButton()
            ->color($aktif ? 'primary' : 'gray')
            ->extraAttributes(['class' => 'at-tombol-tampilan'.($aktif ? ' aktif' : ''), 'aria-pressed' => $aktif ? 'true' : 'false'])
            ->action(function () use ($nilai) {
                Tampilan::simpan($this->kunciTampilan(), $nilai);
                $this->tampilan = $nilai;
                $this->tableRecordsPerPage = $nilai === 'kartu' ? 12 : 10;
                $this->resetPage();
                $this->table = $this->table($this->makeTable());
            });
    }
}
