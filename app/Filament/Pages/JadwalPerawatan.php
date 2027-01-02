<?php

namespace App\Filament\Pages;

use App\Models\NurseryBatch;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Pengingat perawatan bibit: jadwal hari ini, terlambat, dan 7 hari ke depan dari semua batch berjalan. */
class JadwalPerawatan extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Jadwal perawatan';

    protected static ?string $title = 'Jadwal perawatan';
    protected static ?string $cluster = \App\Filament\Clusters\Pembibitan::class;


    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pembibitan.jadwal';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('pembibitan.lihat');
    }

    protected function getViewData(): array
    {
        $hari = today()->toDateString();
        $hingga = today()->addDays(7)->toDateString();
        $batch = NurseryBatch::query()->where('status', 'Berjalan')->with(['protocol', 'logs', 'warehouse'])->orderBy('sown_on')->get();
        $telat = collect(NurseryBatch::jadwalJatuhTempo());
        $datang = collect();
        foreach ($batch as $b) {
            foreach ($b->jadwal(7) as $j) {
                if (! $j['selesai'] && $j['tanggal'] > $hari && $j['tanggal'] <= $hingga) {
                    $datang->push($j + ['batch_id' => $b->id, 'kode' => $b->code, 'tanaman' => $b->protocol?->nama_lengkap,
                        'lokasi' => trim(($b->warehouse?->name ?? '').($b->spot ? ' · '.$b->spot : ''))]);
                }
            }
        }

        return [
            'sekarang' => $telat,
            'datang' => $datang->sortBy('tanggal')->groupBy('tanggal'),
            'siap' => $batch->filter(fn ($b) => $b->expected_ready_on && $b->expected_ready_on->toDateString() <= $hingga),
            'jumlahBatch' => $batch->count(),
            'bolehUbah' => (bool) auth()->user()?->can('pembibitan.ubah'),
        ];
    }
}
